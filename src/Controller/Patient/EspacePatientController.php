<?php

namespace App\Controller\Patient;

use App\Entity\User;
use App\Repository\RendezVousRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Espace patient (/patient) : protégé par access_control ET par IsGranted
 * (double sécurité si la règle access_control est modifiée un jour).
 */
#[Route('/patient')]
#[IsGranted(User::ROLE_PATIENT)]
class EspacePatientController extends AbstractController
{
    #[Route('', name: 'app_patient_accueil', methods: ['GET'])]
    public function accueil(RendezVousRepository $rendezVousRepository): Response
    {
        /** @var User $patient */
        $patient = $this->getUser();

        // uniquement les rendez-vous du patient connecté
        $rendezVous = $rendezVousRepository->findBy(
            ['patient' => $patient],
            ['dateHeureDebut' => 'DESC']
        );

        return $this->render('patient/accueil.html.twig', [
            'patient' => $patient,
            'rendez_vous' => $rendezVous,
        ]);
    }
}
