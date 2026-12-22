<?php

namespace App\Controller;

use App\Repository\CabinetRepository;
use App\Repository\SpecialiteRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PublicController extends AbstractController
{
    #[Route('/', name: 'app_accueil', methods: ['GET'])]
    public function accueil(): Response
    {
        return $this->render('plateforme/accueil.html.twig');
    }

    #[Route('/cabinets', name: 'app_annuaire', methods: ['GET'])]
    public function annuaire(Request $request, CabinetRepository $cabinets, SpecialiteRepository $specialites): Response
    {
        $specialite = (int) $request->query->getString('specialite');
        $ville = trim($request->query->getString('ville'));

        return $this->render('plateforme/annuaire.html.twig', [
            'cabinets' => $cabinets->findVisibles($specialite, $ville),
            'specialites' => $specialites->findBy(['actif' => true], ['nom' => 'ASC']),
            'specialite' => $specialite,
            'ville' => $ville,
        ]);
    }

    #[Route('/c/{slug}', name: 'app_cabinet_public', methods: ['GET'])]
    public function cabinet(string $slug, CabinetRepository $cabinets): Response
    {
        $cabinet = $cabinets->findVisibles(slug: $slug)[0] ?? null;
        if (null === $cabinet) {
            throw $this->createNotFoundException('Cabinet introuvable.');
        }

        return $this->render('plateforme/cabinet.html.twig', ['cabinet' => $cabinet]);
    }
}
