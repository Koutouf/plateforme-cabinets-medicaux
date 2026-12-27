<?php

namespace App\Controller;

use App\Entity\Cabinet;
use App\Entity\DossierMedical;
use App\Entity\Ordonnance;
use App\Form\DossierMedicalType;
use App\Repository\DossierMedicalRepository;
use App\Repository\OrdonnanceRepository;
use App\Repository\RendezVousRepository;
use App\Service\AuditMedical;
use App\Service\PdfOrdonnanceGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UriSigner;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/patient')]
#[IsGranted('ROLE_PATIENT')]
final class PatientMedicalController extends AbstractController
{
    public function __construct(private AuditMedical $audit)
    {
    }

    #[Route('/dossiers', name: 'app_patient_dossiers', methods: ['GET'])]
    public function dossiers(RendezVousRepository $rendezVous): Response
    {
        $cabinets = [];
        foreach ($rendezVous->findBy(['patient' => $this->getUser()]) as $rdv) {
            $cabinets[$rdv->getCabinet()->getId()] = $rdv->getCabinet();
        }

        return $this->render('patient_medical/dossiers.html.twig', ['cabinets' => $cabinets]);
    }

    #[Route('/dossiers/{id<\d+>}', name: 'app_patient_dossier', methods: ['GET', 'POST'])]
    public function dossier(Cabinet $cabinet, Request $request, RendezVousRepository $rendezVous, DossierMedicalRepository $dossiers, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        if (!$rendezVous->findOneBy(['patient' => $user, 'cabinet' => $cabinet])) {
            throw $this->createNotFoundException();
        }

        $dossier = $dossiers->findOneBy(['patient' => $user, 'cabinet' => $cabinet])
            ?? (new DossierMedical())->setPatient($user)->setCabinet($cabinet);

        $form = $this->createForm(DossierMedicalType::class, $dossier);
        $form->remove('notes'); // réservé au cabinet
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($dossier);
            $em->flush();
            $this->audit->tracer('dossier', $dossier->getId());
            $this->addFlash('success', 'Dossier enregistré.');

            return $this->redirectToRoute('app_patient_dossier', ['id' => $cabinet->getId()], Response::HTTP_SEE_OTHER);
        }

        if ($dossier->getId()) {
            $this->audit->tracer('dossier', $dossier->getId());
        }

        return $this->render('patient_medical/dossier.html.twig', ['form' => $form, 'cabinet' => $cabinet]);
    }

    #[Route('/ordonnances', name: 'app_patient_ordonnances', methods: ['GET'])]
    public function ordonnances(OrdonnanceRepository $repository): Response
    {
        $ordonnances = $repository->createQueryBuilder('o')
            ->join('o.rendezVous', 'r')
            ->andWhere('r.patient = :patient')
            ->setParameter('patient', $this->getUser())
            ->orderBy('o.dateEmission', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('patient_medical/ordonnances.html.twig', ['ordonnances' => $ordonnances]);
    }

    #[Route('/ordonnances/{id<\d+>}/pdf', name: 'app_patient_ordonnance_pdf', methods: ['GET'])]
    public function pdf(Ordonnance $ordonnance, UriSigner $signer, Request $request): Response
    {
        $this->verifier($ordonnance);
        $url = $this->generateUrl('app_patient_ordonnance_telecharger', ['id' => $ordonnance->getId(), 'voir' => $request->query->getInt('voir')], UrlGeneratorInterface::ABSOLUTE_URL);

        return $this->redirect($signer->sign($url, new \DateTimeImmutable('+5 minutes')));
    }

    #[Route('/ordonnances/{id<\d+>}/telecharger', name: 'app_patient_ordonnance_telecharger', methods: ['GET'])]
    public function telecharger(Ordonnance $ordonnance, Request $request, UriSigner $signer, PdfOrdonnanceGenerator $generator): Response
    {
        $this->verifier($ordonnance);
        if (!$signer->checkRequest($request)) {
            throw $this->createAccessDeniedException('Lien invalide ou expiré.');
        }
        $this->audit->tracer('pdf ordonnance', $ordonnance->getId());

        return $this->file($generator->generer($ordonnance), 'ordonnance-'.$ordonnance->getId().'.pdf', $request->query->getBoolean('voir') ? 'inline' : 'attachment');
    }

    private function verifier(Ordonnance $ordonnance): void
    {
        if ($ordonnance->getRendezVous()->getPatient() !== $this->getUser()) {
            throw $this->createNotFoundException();
        }
    }
}