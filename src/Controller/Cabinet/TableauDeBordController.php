<?php

namespace App\Controller\Cabinet;

use App\Entity\User;
use App\Repository\MedecinRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/cabinet')]
#[IsGranted(User::ROLE_CABINET)]
class TableauDeBordController extends AbstractController
{
    use CabinetCourantTrait;

    #[Route('', name: 'app_cabinet_accueil', methods: ['GET'])]
    public function index(MedecinRepository $medecinRepository): Response
    {
        $cabinet = $this->cabinetCourant();

        return $this->render('cabinet/tableau_de_bord.html.twig', [
            'cabinet' => $cabinet,
            'nb_medecins' => $medecinRepository->count(['cabinet' => $cabinet]),
        ]);
    }
}
