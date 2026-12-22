<?php

namespace App\Controller\Cabinet;

use App\Entity\Indisponibilite;
use App\Entity\Medecin;
use App\Entity\User;
use App\Form\IndisponibiliteType;
use App\Repository\IndisponibiliteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/cabinet/medecins/{medecinId}/indisponibilites', requirements: ['medecinId' => '\d+'])]
#[IsGranted(User::ROLE_CABINET)]
class IndisponibiliteController extends AbstractController
{
    use CabinetCourantTrait;

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    #[Route('', name: 'app_cabinet_indispo_index', methods: ['GET'])]
    public function index(
        #[MapEntity(id: 'medecinId')] Medecin $medecin,
        IndisponibiliteRepository $repository,
    ): Response {
        $this->verifierMedecinDuCabinet($medecin);

        return $this->render('cabinet/indisponibilite/index.html.twig', [
            'medecin' => $medecin,
            'indisponibilites' => $repository->findBy(['medecin' => $medecin], ['dateHeureDebut' => 'DESC']),
        ]);
    }

    #[Route('/nouvelle', name: 'app_cabinet_indispo_new', methods: ['GET', 'POST'])]
    public function new(Request $request, #[MapEntity(id: 'medecinId')] Medecin $medecin): Response
    {
        $this->verifierMedecinDuCabinet($medecin);

        $indisponibilite = new Indisponibilite();
        $indisponibilite->setMedecin($medecin);
        $form = $this->createForm(IndisponibiliteType::class, $indisponibilite);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($indisponibilite);
            $this->entityManager->flush();
            $this->addFlash('success', 'L\'indisponibilité a été ajoutée.');

            return $this->redirectToRoute('app_cabinet_indispo_index', ['medecinId' => $medecin->getId()]);
        }

        return $this->render('cabinet/indisponibilite/form.html.twig', [
            'form' => $form,
            'medecin' => $medecin,
            'titre' => 'Nouvelle indisponibilité',
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_cabinet_indispo_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        #[MapEntity(id: 'medecinId')] Medecin $medecin,
        #[MapEntity(id: 'id')] Indisponibilite $indisponibilite,
    ): Response {
        $this->verifierIndispo($medecin, $indisponibilite);

        $form = $this->createForm(IndisponibiliteType::class, $indisponibilite);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->addFlash('success', 'L\'indisponibilité a été modifiée.');

            return $this->redirectToRoute('app_cabinet_indispo_index', ['medecinId' => $medecin->getId()]);
        }

        return $this->render('cabinet/indisponibilite/form.html.twig', [
            'form' => $form,
            'medecin' => $medecin,
            'titre' => 'Modifier l\'indisponibilité',
        ]);
    }

    #[Route('/{id}/supprimer', name: 'app_cabinet_indispo_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(
        Request $request,
        #[MapEntity(id: 'medecinId')] Medecin $medecin,
        #[MapEntity(id: 'id')] Indisponibilite $indisponibilite,
    ): Response {
        $this->verifierIndispo($medecin, $indisponibilite);

        if (!$this->isCsrfTokenValid('delete'.$indisponibilite->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $this->entityManager->remove($indisponibilite);
        $this->entityManager->flush();
        $this->addFlash('success', 'L\'indisponibilité a été supprimée.');

        return $this->redirectToRoute('app_cabinet_indispo_index', ['medecinId' => $medecin->getId()]);
    }

    /**
     * Le médecin doit être du cabinet du gérant ET l'indisponibilité doit appartenir à ce médecin
     * (sinon on pourrait modifier l'indispo d'un autre cabinet en changeant l'id dans l'URL).
     */
    private function verifierIndispo(Medecin $medecin, Indisponibilite $indisponibilite): void
    {
        $this->verifierMedecinDuCabinet($medecin);
        if ($indisponibilite->getMedecin()?->getId() !== $medecin->getId()) {
            throw $this->createNotFoundException();
        }
    }
}
