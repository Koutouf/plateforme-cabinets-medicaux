<?php

namespace App\Controller;

use App\Entity\Medecin;
use App\Repository\CabinetRepository;
use App\Repository\MedecinRepository;
use App\Repository\SpecialiteRepository;
use App\Service\CreneauService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Recherche publique de médecins par nom, spécialité et disponibilité à une date (cahier des charges, 3.2).
 */
class RechercheMedecinController extends AbstractController
{
    #[Route('/medecins', name: 'app_medecins', methods: ['GET'])]
    public function index(
        Request $request,
        CabinetRepository $cabinets,
        MedecinRepository $medecins,
        SpecialiteRepository $specialites,
        CreneauService $creneauService,
    ): Response {
        $nom = trim($request->query->getString('nom'));
        $specialite = (int) $request->query->getString('specialite');
        $date = $request->query->getString('date');
        $jour = $creneauService->lireJour($date);

        // uniquement les médecins des cabinets visibles (validés, avec un abonnement actif)
        $resultats = $medecins->rechercher($cabinets->findVisibles($specialite), $nom);
        if (null !== $jour) {
            $resultats = array_filter(
                $resultats,
                fn (Medecin $m) => [] !== $creneauService->creneauxDisponibles($m, $jour),
            );
        }

        return $this->render('medecin/recherche.html.twig', [
            'medecins' => $resultats,
            'specialites' => $specialites->findBy(['actif' => true], ['nom' => 'ASC']),
            'nom' => $nom,
            'specialite' => $specialite,
            'jour' => $jour,
            'date_invalide' => '' !== $date && null === $jour,
            'aujourdhui' => new \DateTimeImmutable('today'),
            'jour_max' => new \DateTimeImmutable('today +'.CreneauService::JOURS_MAX.' days'),
        ]);
    }
}
