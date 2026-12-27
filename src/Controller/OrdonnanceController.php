<?php

namespace App\Controller;

use App\Entity\Cabinet;
use App\Entity\LigneOrdonnance;
use App\Entity\Ordonnance;
use App\Entity\RendezVous;
use App\Entity\User;
use App\Form\OrdonnanceType;
use App\Repository\MedicamentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Repository\DossierMedicalRepository;
use App\Service\VerificateurAllergies;
use Symfony\Component\Form\FormError;

#[Route('/cabinet/ordonnances')]
#[IsGranted('ROLE_CABINET')]
final class OrdonnanceController extends AbstractController
{
    public function __construct(private \App\Service\AuditMedical $audit)
    {
    }

    
    #[Route('', name: 'app_ordonnance_index', methods: ['GET'])]
    public function index(\App\Repository\OrdonnanceRepository $ordonnances, \App\Repository\RendezVousRepository $rendezVous): Response
    {
        $cabinet = $this->cabinet();

        return $this->render('ordonnance/index.html.twig', [
            'ordonnances' => $ordonnances->findBy(['cabinet' => $cabinet], ['dateEmission' => 'DESC']),
            'rendez_vous' => $rendezVous->findBy([
                'cabinet' => $cabinet,
                'statut' => [\App\Enum\StatutRendezVous::CONFIRME, \App\Enum\StatutRendezVous::TERMINE],
            ], ['dateHeureDebut' => 'DESC']),
        ]);
    }
    #[Route('/nouvelle/{id<\d+>}', name: 'app_ordonnance_new', methods: ['GET', 'POST'])]
    public function new(RendezVous $rdv, Request $request, MedicamentRepository $medicaments, EntityManagerInterface $em , DossierMedicalRepository $dossiers, VerificateurAllergies $verificateur): Response
    {
        $cabinet = $this->cabinet();
        if ($rdv->getCabinet() !== $cabinet) {
            throw $this->createNotFoundException();
        }

        $ordonnance = (new Ordonnance())->setRendezVous($rdv)->setMedecin($rdv->getMedecin());
        if (!$ordonnance->isRendezVousEligible()) {
            throw $this->createAccessDeniedException('Rendez-vous non confirmé.');
        }
        $ordonnance->addLigne(new LigneOrdonnance());

        $form = $this->createForm(OrdonnanceType::class, $ordonnance, [
            'medicaments' => $medicaments->findBy(['cabinet' => $cabinet], ['designation' => 'ASC']),
        ]);
        $form->handleRequest($request);

                if ($form->isSubmitted() && $form->isValid()) {
            $dossier = $dossiers->findOneBy(['patient' => $rdv->getPatient(), 'cabinet' => $cabinet]);
            $conflits = $verificateur->conflits($ordonnance, $dossier);

            if (!$conflits) {
                $em->persist($ordonnance);
                $em->flush();

                return $this->redirectToRoute('app_ordonnance_show', ['id' => $ordonnance->getId()], Response::HTTP_SEE_OTHER);
            }

            foreach ($conflits as $nom) {
                $form->addError(new FormError("Allergie du patient : $nom est contre-indiqué."));
            }
        }

        return $this->render('ordonnance/new.html.twig', ['form' => $form, 'rdv' => $rdv]);
    }

    #[Route('/{id<\d+>}', name: 'app_ordonnance_show', methods: ['GET'])]
    public function show(Ordonnance $ordonnance): Response
    {
        if (!$this->isGranted('ORDONNANCE_VOIR', $ordonnance)) {
            throw $this->createNotFoundException();
        }

        $this->audit->tracer('ordonnance', $ordonnance->getId());
        return $this->render('ordonnance/show.html.twig', ['ordonnance' => $ordonnance]);
    }
        #[Route('/{id<\d+>}/pdf', name: 'app_ordonnance_pdf', methods: ['GET'])]
    public function pdf(Ordonnance $ordonnance, \Symfony\Component\HttpFoundation\UriSigner $signer): Response
    {
        if (!$this->isGranted('ORDONNANCE_VOIR', $ordonnance)) {
            throw $this->createNotFoundException();
        }

        $url = $this->generateUrl('app_ordonnance_telecharger', ['id' => $ordonnance->getId()], \Symfony\Component\Routing\Generator\UrlGeneratorInterface::ABSOLUTE_URL);

        return $this->redirect($signer->sign($url, new \DateTimeImmutable('+5 minutes')));
    }

    #[Route('/{id<\d+>}/telecharger', name: 'app_ordonnance_telecharger', methods: ['GET'])]
    public function telecharger(Ordonnance $ordonnance, Request $request, \Symfony\Component\HttpFoundation\UriSigner $signer, \App\Service\PdfOrdonnanceGenerator $generator): Response
    {
        if (!$this->isGranted('ORDONNANCE_VOIR', $ordonnance)) {
            throw $this->createNotFoundException();
        }
        if (!$signer->checkRequest($request)) {
            throw $this->createAccessDeniedException('Lien invalide ou expiré.');
        }

        $this->audit->tracer('pdf ordonnance', $ordonnance->getId());

        return $this->file($generator->generer($ordonnance), 'ordonnance-'.$ordonnance->getId().'.pdf');
    }

    private function cabinet(): Cabinet
    {
        $user = $this->getUser();
        if (!$user instanceof User || null === $user->getCabinet()) {
            throw $this->createAccessDeniedException();
        }

        return $user->getCabinet();
    }
    
}