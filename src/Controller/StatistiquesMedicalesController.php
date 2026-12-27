<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\DossierMedicalRepository;
use App\Repository\LigneOrdonnanceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_CABINET')]
final class StatistiquesMedicalesController extends AbstractController
{
    #[Route('/cabinet/statistiques-medicales', name: 'app_stats_medicales', methods: ['GET'])]
    public function index(LigneOrdonnanceRepository $lignes, DossierMedicalRepository $dossiers): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || null === $user->getCabinet()) {
            throw $this->createAccessDeniedException();
        }
        $cabinet = $user->getCabinet();

        $prescrits = $lignes->createQueryBuilder('l')
            ->select('m.designation AS nom, COUNT(l.id) AS total')
            ->join('l.medicament', 'm')
            ->join('l.ordonnance', 'o')
            ->andWhere('o.cabinet = :cabinet')
            ->setParameter('cabinet', $cabinet)
            ->groupBy('m.id, m.designation')
            ->orderBy('total', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getArrayResult();

        $allergies = [];
        foreach ($dossiers->findBy(['cabinet' => $cabinet]) as $dossier) {
            foreach ($dossier->getAllergies() ?? [] as $allergie) {
                $allergies[$allergie->libelle()] = ($allergies[$allergie->libelle()] ?? 0) + 1;
            }
        }

        return $this->render('statistiques_medicales/index.html.twig', [
            'medicaments' => ['noms' => array_column($prescrits, 'nom'), 'totaux' => array_column($prescrits, 'total')],
            'allergies' => ['noms' => array_keys($allergies), 'totaux' => array_values($allergies)],
        ]);
    }
}