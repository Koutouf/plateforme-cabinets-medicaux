<?php

namespace App\Controller;

use App\Entity\Cabinet;
use App\Entity\DossierMedical;
use App\Entity\User;
use App\Form\DossierMedicalType;
use App\Repository\DossierMedicalRepository;
use App\Repository\RendezVousRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/cabinet/dossiers')]
#[IsGranted('ROLE_CABINET')]
final class DossierMedicalController extends AbstractController
{
    public function __construct(private \App\Service\AuditMedical $audit)
    {
    }

    #[Route('', name: 'app_dossier_index', methods: ['GET'])]
    public function index(DossierMedicalRepository $dossiers): Response
    {
        return $this->render('dossier/index.html.twig', [
            'dossiers' => $dossiers->findBy(['cabinet' => $this->cabinet()]),
        ]);
    }

    #[Route('/nouveau', name: 'app_dossier_new', methods: ['GET', 'POST'])]
    public function new(Request $request, DossierMedicalRepository $dossiers, RendezVousRepository $rendezVous, EntityManagerInterface $em): Response
    {
        $cabinet = $this->cabinet();

        // seulement les patients de ce cabinet qui n'ont pas encore de dossier
        $patients = [];
        foreach ($rendezVous->findBy(['cabinet' => $cabinet]) as $rdv) {
            $patient = $rdv->getPatient();
            if (!$dossiers->findOneBy(['patient' => $patient, 'cabinet' => $cabinet])) {
                $patients[$patient->getId()] = $patient;
            }
        }

        $dossier = (new DossierMedical())->setCabinet($cabinet);
        $form = $this->createForm(DossierMedicalType::class, $dossier, ['patients' => array_values($patients)]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($dossier);
            $em->flush();

            return $this->redirectToRoute('app_dossier_show', ['id' => $dossier->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('dossier/form.html.twig', ['form' => $form, 'titre' => 'Nouveau dossier']);
    }

    #[Route('/{id<\d+>}', name: 'app_dossier_show', methods: ['GET'])]
    public function show(DossierMedical $dossier): Response
    {
        $this->verifier($dossier);
        $this->audit->tracer('dossier', $dossier->getId());

        return $this->render('dossier/show.html.twig', ['dossier' => $dossier]);
    }

    #[Route('/{id<\d+>}/modifier', name: 'app_dossier_edit', methods: ['GET', 'POST'])]
    public function edit(DossierMedical $dossier, Request $request, EntityManagerInterface $em): Response
    {
        $this->verifier($dossier);
        $this->audit->tracer('dossier', $dossier->getId());
        $form = $this->createForm(DossierMedicalType::class, $dossier);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            return $this->redirectToRoute('app_dossier_show', ['id' => $dossier->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('dossier/form.html.twig', ['form' => $form, 'titre' => 'Modifier le dossier']);
    }

    private function cabinet(): Cabinet
    {
        $user = $this->getUser();
        if (!$user instanceof User || null === $user->getCabinet()) {
            throw $this->createAccessDeniedException();
        }

        return $user->getCabinet();
    }

    private function verifier(DossierMedical $dossier): void
    {
        if (!$this->isGranted('DOSSIER_ACCES', $dossier)) {
            throw $this->createNotFoundException();
        }
    }
}