<?php

namespace App\Controller\Cabinet;

use App\Entity\RendezVous;
use App\Entity\User;
use App\Enum\StatutRendezVous;
use App\Repository\MedecinRepository;
use App\Repository\RendezVousRepository;
use App\Security\Voter\RendezVousVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/cabinet/rendez-vous')]
#[IsGranted(User::ROLE_CABINET)]
class RendezVousController extends AbstractController
{
    use CabinetCourantTrait;

    #[Route('', name: 'app_cabinet_rdv_index', methods: ['GET'])]
    public function index(Request $request, RendezVousRepository $rendezVousRepository, MedecinRepository $medecinRepository): Response
    {
        $cabinet = $this->cabinetCourant();
        $medecins = $medecinRepository->findBy(['cabinet' => $cabinet], ['nom' => 'ASC']);

        // filtres lus dans l'URL et VALIDÉS (valeur inconnue = filtre ignoré)
        $statut = StatutRendezVous::tryFrom($request->query->getString('statut'));
        $medecin = null;
        foreach ($medecins as $m) {
            if ($m->getId() === (int) $request->query->getString('medecin')) {
                $medecin = $m; // seulement un médecin DE CE cabinet
            }
        }
        $du = $this->lireDate($request->query->getString('du'));
        $au = $this->lireDate($request->query->getString('au'));

        return $this->render('cabinet/rendez_vous/index.html.twig', [
            'rendez_vous' => $rendezVousRepository->rechercherPourCabinet($cabinet, $statut, $medecin, $du, $au),
            'medecins' => $medecins,
            'statuts' => StatutRendezVous::cases(),
            'filtres' => ['statut' => $statut, 'medecin' => $medecin, 'du' => $du, 'au' => $au],
            'maintenant' => new \DateTimeImmutable(),
        ]);
    }

    #[Route('/{id}/{action}', name: 'app_cabinet_rdv_action', requirements: ['id' => '\d+', 'action' => 'confirmer|annuler|terminer'], methods: ['POST'])]
    public function action(RendezVous $rdv, string $action, Request $request, EntityManagerInterface $entityManager, TranslatorInterface $translator): Response
    {
        // le gérant ne peut agir que sur les RDV de SON cabinet
        $this->denyAccessUnlessGranted(RendezVousVoter::VIEW, $rdv);

        if (!$this->isCsrfTokenValid($action.$rdv->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            match ($action) {
                'confirmer' => $rdv->confirmer(),
                'annuler' => $this->annuler($rdv),
                'terminer' => $this->terminer($rdv),
            };
            $entityManager->flush();
            $this->addFlash('success', $translator->trans('Rendez-vous mis à jour : %statut%.', [
                '%statut%' => $translator->trans($rdv->getStatut()->libelle()),
            ]));
        } catch (\LogicException $e) {
            // transition interdite (ex. terminer un RDV en attente)
            $this->addFlash('danger', $e->getMessage());
        }

        // on revient sur la liste avec les mêmes filtres (uniquement si le Referer est bien notre page)
        $referer = (string) $request->headers->get('referer');
        if (str_starts_with($referer, $request->getSchemeAndHttpHost().$this->generateUrl('app_cabinet_rdv_index'))) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute('app_cabinet_rdv_index');
    }

    private function annuler(RendezVous $rdv): void
    {
        $this->denyAccessUnlessGranted(RendezVousVoter::CANCEL, $rdv);
        $rdv->annuler();
    }

    private function terminer(RendezVous $rdv): void
    {
        if ($rdv->getDateHeureDebut() > new \DateTimeImmutable()) {
            throw new \LogicException('Un rendez-vous ne peut être terminé qu\'une fois son heure passée.');
        }
        $rdv->terminer();
    }

    private function lireDate(string $valeur): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

        return (false !== $date && $date->format('Y-m-d') === $valeur) ? $date : null;
    }
}
