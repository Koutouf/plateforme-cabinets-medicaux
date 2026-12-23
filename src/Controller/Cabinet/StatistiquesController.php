<?php

namespace App\Controller\Cabinet;

use App\Entity\User;
use App\Enum\StatutRendezVous;
use App\Repository\RendezVousRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/cabinet/statistiques')]
#[IsGranted(User::ROLE_CABINET)]
class StatistiquesController extends AbstractController
{
    use CabinetCourantTrait;

    #[Route('', name: 'app_cabinet_stats', methods: ['GET'])]
    public function index(RendezVousRepository $rendezVousRepository, TranslatorInterface $translator): Response
    {
        $cabinet = $this->cabinetCourant();

        $parStatut = $rendezVousRepository->compterParStatut($cabinet);
        $total = array_sum($parStatut);
        $tauxAnnulation = $total > 0 ? round(100 * $parStatut[StatutRendezVous::ANNULE->value] / $total, 1) : 0;

        $parMois = $rendezVousRepository->compterParMois($cabinet, 6);
        $libellesMois = array_map(
            fn (string $mois) => \DateTimeImmutable::createFromFormat('!Y-m', $mois)->format('m/Y'),
            array_keys($parMois)
        );

        $libellesStatut = array_map(fn (StatutRendezVous $s) => $translator->trans($s->libelle()), StatutRendezVous::cases());

        return $this->render('cabinet/statistiques.html.twig', [
            'total' => $total,
            'par_statut' => $parStatut,
            'taux_annulation' => $tauxAnnulation,
            'par_medecin' => $rendezVousRepository->compterParMedecin($cabinet),
            // données des graphiques (Chart.js)
            'graph_mois' => ['labels' => $libellesMois, 'valeurs' => array_values($parMois)],
            'graph_statut' => ['labels' => $libellesStatut, 'valeurs' => array_values($parStatut)],
        ]);
    }
}
