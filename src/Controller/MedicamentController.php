<?php

namespace App\Controller;

use App\Entity\Cabinet;
use App\Entity\Medicament;
use App\Entity\User;
use App\Form\MedicamentType;
use App\Repository\LigneOrdonnanceRepository;
use App\Repository\MedicamentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/cabinet/medicaments')]
#[IsGranted('ROLE_CABINET')]
final class MedicamentController extends AbstractController
{
    public function __construct(private \App\Service\ImageMedicament $images)
    {
    }

    #[Route('', name: 'app_medicament_index', methods: ['GET'])]
    public function index(MedicamentRepository $repository, LigneOrdonnanceRepository $lignes): Response
    {
        return $this->render('medicament/index.html.twig', [
            'medicaments' => $repository->findBy(['cabinet' => $this->cabinet()], ['designation' => 'ASC']),
            'utilises' => $lignes->idsMedicamentsPrescrits($this->cabinet()),
        ]);
    }

    #[Route('/new', name: 'app_medicament_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $medicament = (new Medicament())->setCabinet($this->cabinet());
        $form = $this->createForm(MedicamentType::class, $medicament);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->images->traiter($form->get('imageFile')->getData(), $medicament);
            $em->persist($medicament);
            $em->flush();

            return $this->redirectToRoute('app_medicament_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('medicament/new.html.twig', ['medicament' => $medicament, 'form' => $form]);
    }

    #[Route('/{id<\d+>}', name: 'app_medicament_show', methods: ['GET'])]
    public function show(Medicament $medicament): Response
    {
        $this->verifier($medicament);

        return $this->render('medicament/show.html.twig', ['medicament' => $medicament]);
    }

    #[Route('/{id<\d+>}/edit', name: 'app_medicament_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Medicament $medicament, EntityManagerInterface $em): Response
    {
        $this->verifier($medicament);
        $form = $this->createForm(MedicamentType::class, $medicament);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->images->traiter($form->get('imageFile')->getData(), $medicament);
            $em->flush();

            return $this->redirectToRoute('app_medicament_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('medicament/edit.html.twig', ['medicament' => $medicament, 'form' => $form]);
    }

    #[Route('/{id<\d+>}', name: 'app_medicament_delete', methods: ['POST'])]
    public function delete(Request $request, Medicament $medicament, EntityManagerInterface $em, LigneOrdonnanceRepository $lignes): Response
    {
        $this->verifier($medicament);

        if ($this->isCsrfTokenValid('delete'.$medicament->getId(), $request->getPayload()->getString('_token'))) {
            if ($lignes->count(['medicament' => $medicament]) > 0) {
                $this->addFlash('danger', 'Ce médicament figure dans une ordonnance : suppression impossible.');
            } else {
                $this->images->supprimer($medicament);
                $em->remove($medicament);
                $em->flush();
            }
        }

        return $this->redirectToRoute('app_medicament_index', [], Response::HTTP_SEE_OTHER);
    }

    private function cabinet(): Cabinet
    {
        $user = $this->getUser();
        if (!$user instanceof User || null === $user->getCabinet()) {
            throw $this->createAccessDeniedException();
        }

        return $user->getCabinet();
    }

    private function verifier(Medicament $medicament): void
    {
        if ($medicament->getCabinet() !== $this->cabinet()) {
            throw $this->createNotFoundException();
        }
    }
}