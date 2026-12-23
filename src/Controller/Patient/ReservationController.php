<?php

namespace App\Controller\Patient;

use App\Entity\Medecin;
use App\Entity\RendezVous;
use App\Entity\User;
use App\Enum\StatutAbonnement;
use App\Repository\CabinetRepository;
use App\Repository\MedecinRepository;
use App\Repository\RendezVousRepository;
use App\Security\Voter\RendezVousVoter;
use App\Service\CreneauService;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/patient')]
#[IsGranted(User::ROLE_PATIENT)]
class ReservationController extends AbstractController
{
    private const JOURS_MAX = 90; // on peut réserver jusqu'à 3 mois à l'avance

    public function __construct(
        private CabinetRepository $cabinetRepository,
        private CreneauService $creneauService,
    ) {
    }

    /** 1. Choix du médecin dans un cabinet (visible = validé + abonnement actif). */
    #[Route('/reserver/{slug}', name: 'app_reservation_cabinet', methods: ['GET'])]
    public function choisirMedecin(string $slug, MedecinRepository $medecinRepository): Response
    {
        $cabinet = $this->cabinetRepository->findVisibles(slug: $slug)[0] ?? null;
        if (null === $cabinet) {
            throw $this->createNotFoundException('Cabinet introuvable.');
        }

        return $this->render('patient/reservation/medecins.html.twig', [
            'cabinet' => $cabinet,
            'medecins' => $medecinRepository->findBy(['cabinet' => $cabinet], ['nom' => 'ASC']),
        ]);
    }

    /** 2. Choix du jour et du créneau. */
    #[Route('/reserver/medecin/{id}', name: 'app_reservation_medecin', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function choisirCreneau(Medecin $medecin): Response
    {
        $this->verifierCabinetVisible($medecin);

        return $this->render('patient/reservation/creneaux.html.twig', [
            'medecin' => $medecin,
            'aujourdhui' => new \DateTimeImmutable('today'),
            'jour_max' => new \DateTimeImmutable('today +'.self::JOURS_MAX.' days'),
        ]);
    }

    /** Créneaux libres d'un jour, en JSON (appelé par le sélecteur dynamique). */
    #[Route('/reserver/medecin/{id}/creneaux', name: 'app_reservation_creneaux', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function creneauxJson(Medecin $medecin, Request $request): JsonResponse
    {
        $this->verifierCabinetVisible($medecin);
        $jour = $this->lireJour($request->query->getString('jour'));
        if (null === $jour) {
            return $this->json(['creneaux' => []]);
        }

        $creneaux = array_map(
            fn (\DateTimeImmutable $c) => ['valeur' => $c->format('Y-m-d\TH:i'), 'heure' => $c->format('H:i')],
            $this->creneauService->creneauxDisponibles($medecin, $jour)
        );

        return $this->json(['creneaux' => $creneaux]);
    }

    /** 3. Réservation. */
    #[Route('/reserver/medecin/{id}', name: 'app_reservation_confirmer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function reserver(
        Medecin $medecin,
        Request $request,
        EntityManagerInterface $entityManager,
        RendezVousRepository $rendezVousRepository,
        TranslatorInterface $translator,
    ): Response {
        $this->verifierCabinetVisible($medecin);
        $retour = $this->redirectToRoute('app_reservation_medecin', ['id' => $medecin->getId()]);

        if (!$this->isCsrfTokenValid('reserver'.$medecin->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $debut = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $request->getPayload()->getString('debut'));
        // revérification serveur : le créneau doit être un des créneaux libres (heure, jour, indispo, RDV existants)
        if (false === $debut || !$this->creneauService->estCreneauDisponible($medecin, $debut)) {
            $this->addFlash('danger', 'Ce créneau n\'est pas disponible. Choisissez-en un autre.');

            return $retour;
        }

        // quota de rendez-vous par mois du plan (TODO : QuotaChecker du Binôme C)
        $cabinet = $medecin->getCabinet();
        $quota = null;
        foreach ($cabinet->getAbonnements() as $abonnement) {
            if (StatutAbonnement::ACTIF === $abonnement->getStatut()) {
                $quota = $abonnement->getPlanAbonnement()?->getNbRdvParMois();
            }
        }
        if (null !== $quota && $rendezVousRepository->countDuCabinetPourMois($cabinet, $debut) >= $quota) {
            $this->addFlash('danger', 'Ce cabinet n\'accepte plus de rendez-vous ce mois-ci.');

            return $retour;
        }

        /** @var User $patient */
        $patient = $this->getUser();
        $motif = trim($request->getPayload()->getString('motif'));

        $rdv = (new RendezVous())
            ->setPatient($patient)
            ->setMedecin($medecin) // fixe aussi le cabinet
            ->setDateHeureDebut($debut)
            ->setDateHeureFin($this->creneauService->finDuCreneau($debut))
            ->setMotif('' !== $motif ? mb_substr($motif, 0, 255) : null);

        try {
            // transaction + contrainte d'unicité (medecin, creneau_actif) :
            // si deux patients valident le même créneau en même temps, un seul passe
            $entityManager->wrapInTransaction(function () use ($entityManager, $rdv) {
                $entityManager->persist($rdv);
                $entityManager->flush();
            });
        } catch (UniqueConstraintViolationException) {
            $this->addFlash('danger', 'Désolé, ce créneau vient d\'être réservé par quelqu\'un d\'autre.');

            return $retour;
        }

        $this->addFlash('success', $translator->trans('Rendez-vous demandé avec %nom% le %jour% à %heure%. Il sera confirmé par le cabinet.', [
            '%nom%' => $medecin->getNomComplet(),
            '%jour%' => $debut->format('d/m/Y'),
            '%heure%' => $debut->format('H:i'),
        ]));

        return $this->redirectToRoute('app_patient_accueil');
    }

    /** Annulation par le patient (plus de 24 h avant), contrôlée par le RendezVousVoter. */
    #[Route('/rendez-vous/{id}/annuler', name: 'app_patient_rdv_annuler', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function annuler(RendezVous $rdv, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted(RendezVousVoter::CANCEL, $rdv);

        if (!$this->isCsrfTokenValid('annuler'.$rdv->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $rdv->annuler();
        $entityManager->flush();
        $this->addFlash('success', 'Votre rendez-vous a été annulé.');

        return $this->redirectToRoute('app_patient_accueil');
    }

    private function verifierCabinetVisible(Medecin $medecin): void
    {
        $slug = $medecin->getCabinet()?->getSlug();
        if (null === $slug || [] === $this->cabinetRepository->findVisibles(slug: $slug)) {
            throw $this->createNotFoundException();
        }
    }

    /** Jour valide = format AAAA-MM-JJ, entre aujourd'hui et +90 jours. */
    private function lireJour(string $valeur): ?\DateTimeImmutable
    {
        $jour = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);
        if (false === $jour || $jour->format('Y-m-d') !== $valeur) {
            return null;
        }
        $aujourdhui = new \DateTimeImmutable('today');
        if ($jour < $aujourdhui || $jour > $aujourdhui->modify('+'.self::JOURS_MAX.' days')) {
            return null;
        }

        return $jour;
    }
}
