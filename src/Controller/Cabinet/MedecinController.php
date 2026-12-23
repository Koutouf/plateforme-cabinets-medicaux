<?php

namespace App\Controller\Cabinet;

use App\Entity\Cabinet;
use App\Entity\Medecin;
use App\Entity\User;
use App\Enum\StatutAbonnement;
use App\Form\MedecinType;
use App\Repository\MedecinRepository;
use App\Service\PhotoUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/cabinet/medecins')]
#[IsGranted(User::ROLE_CABINET)]
class MedecinController extends AbstractController
{
    use CabinetCourantTrait;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private PhotoUploader $photoUploader,
    ) {
    }

    #[Route('', name: 'app_cabinet_medecin_index', methods: ['GET'])]
    public function index(MedecinRepository $medecinRepository): Response
    {
        $cabinet = $this->cabinetCourant();

        return $this->render('cabinet/medecin/index.html.twig', [
            'medecins' => $medecinRepository->findBy(['cabinet' => $cabinet], ['nom' => 'ASC']),
            'quota' => $this->quotaMedecins($cabinet),
            'nb_medecins' => $medecinRepository->count(['cabinet' => $cabinet]),
        ]);
    }

    #[Route('/nouveau', name: 'app_cabinet_medecin_new', methods: ['GET', 'POST'])]
    public function new(Request $request, MedecinRepository $medecinRepository): Response
    {
        $cabinet = $this->cabinetCourant();

        // Quota du plan d'abonnement, contrôlé côté serveur
        $quota = $this->quotaMedecins($cabinet);
        if (null === $quota || $medecinRepository->count(['cabinet' => $cabinet]) >= $quota) {
            $this->addFlash('danger', 'Quota de médecins atteint pour votre plan d\'abonnement (ou abonnement inactif).');

            return $this->redirectToRoute('app_cabinet_medecin_index');
        }

        $medecin = new Medecin();
        $medecin->setCabinet($cabinet); // jamais choisi par l'utilisateur
        $form = $this->createForm(MedecinType::class, $medecin);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->traiterPhoto($form->get('photoFichier')->getData(), $medecin);
            $this->entityManager->persist($medecin);
            $this->entityManager->flush();

            $this->addFlash('success', 'Le médecin a été ajouté.');

            return $this->redirectToRoute('app_cabinet_medecin_index');
        }

        return $this->render('cabinet/medecin/form.html.twig', [
            'form' => $form,
            'medecin' => $medecin,
            'titre' => 'Ajouter un médecin',
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_cabinet_medecin_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Medecin $medecin, TranslatorInterface $translator): Response
    {
        $this->verifierMedecinDuCabinet($medecin);

        $form = $this->createForm(MedecinType::class, $medecin);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->traiterPhoto($form->get('photoFichier')->getData(), $medecin);
            $this->entityManager->flush();

            $this->addFlash('success', 'Le médecin a été modifié.');

            return $this->redirectToRoute('app_cabinet_medecin_index');
        }

        return $this->render('cabinet/medecin/form.html.twig', [
            'form' => $form,
            'medecin' => $medecin,
            'titre' => $translator->trans('Modifier %nom%', ['%nom%' => $medecin->getNomComplet()]),
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_cabinet_medecin_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Medecin $medecin): Response
    {
        $this->verifierMedecinDuCabinet($medecin);

        if (!$this->isCsrfTokenValid('delete'.$medecin->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if (!$medecin->getRendezVous()->isEmpty()) {
            $this->addFlash('danger', 'Impossible de supprimer un médecin qui a des rendez-vous.');

            return $this->redirectToRoute('app_cabinet_medecin_index');
        }

        foreach ($medecin->getIndisponibilites() as $indisponibilite) {
            $this->entityManager->remove($indisponibilite);
        }
        $this->photoUploader->supprimer($medecin->getPhoto());
        $this->entityManager->remove($medecin);
        $this->entityManager->flush();

        $this->addFlash('success', 'Le médecin a été supprimé.');

        return $this->redirectToRoute('app_cabinet_medecin_index');
    }

    private function traiterPhoto(?UploadedFile $fichier, Medecin $medecin): void
    {
        if (null === $fichier) {
            return;
        }

        $ancienne = $medecin->getPhoto();
        $medecin->setPhoto($this->photoUploader->enregistrer($fichier));
        $this->photoUploader->supprimer($ancienne);
    }

    /**
     * Nombre max de médecins du plan de l'abonnement ACTIF (null = pas d'abonnement actif).
     * TODO : remplacer par le QuotaChecker du Binôme C quand il sera fusionné.
     */
    private function quotaMedecins(Cabinet $cabinet): ?int
    {
        foreach ($cabinet->getAbonnements() as $abonnement) {
            if (StatutAbonnement::ACTIF === $abonnement->getStatut()) {
                return $abonnement->getPlanAbonnement()?->getNbMedecinsMax();
            }
        }

        return null;
    }
}
