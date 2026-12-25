<?php

namespace App\Controller;

use App\Entity\Cabinet;
use App\Entity\User;
use App\Enum\StatutCabinet;
use App\Form\CabinetRegistrationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

class CabinetRegistrationController extends AbstractController
{
    #[Route('/inscription-cabinet', name: 'app_cabinet_register')]
    public function register(
        Request $request, 
        UserPasswordHasherInterface $passwordHasher, 
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $form = $this->createForm(CabinetRegistrationType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            // 1. Création de l'utilisateur (Gérant)
            $user = new User();
            $user->setEmail($data['email']);
            $user->setNom($data['nomUser']);
            $user->setPrenom($data['prenomUser']);
            $user->setRoles(['ROLE_CABINET']);
            $user->setPassword($passwordHasher->hashPassword($user, $data['password']));
            $user->setIsVerified(false);
            $entityManager->persist($user);

            // 2. Création du Cabinet
            $cabinet = new Cabinet();
            $cabinet->setNom($data['nomCabinet']);
            $cabinet->setSlug(strtolower($slugger->slug($data['nomCabinet'])));
            $cabinet->setVille($data['ville']);
            $cabinet->setAdresse($data['adresse']);
            $cabinet->setTelephone($data['telephone']);
            $cabinet->setNumeroOrdre($data['numero_ordre']);
            $cabinet->setEmail($data['email']);
            $cabinet->setSpecialite($data['specialite']);
            $cabinet->setStatut(StatutCabinet::EN_ATTENTE);
            // La dateInscription est initialisée automatiquement dans le constructeur de Cabinet
            
            // Lien entre le gérant et son cabinet
            $user->setCabinet($cabinet); 
            $entityManager->persist($cabinet);

            // 3. Gestion des uploads
            $this->handleFileUpload($form['logo']->getData(), $cabinet, 'logo', 'logos');
            $this->handleFileUpload($form['justificatif']->getData(), $cabinet, 'justificatif', 'justificatifs');

            $entityManager->flush();

            $this->addFlash('success', 'Votre cabinet a été inscrit. Il est en attente de validation par un administrateur.');
            return $this->redirectToRoute('app_login');
        }

        return $this->render('cabinet_registration/register.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    private function handleFileUpload($file, $entity, $property, $directory): void
    {
        if ($file) {
            $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = transliterator_transliterate('Any-Latin; Latin-ASCII; [^A-Za-z0-9_] remove; Lower()', $originalFilename);
            $newFilename = $safeFilename.'-'.uniqid().'.'.$file->guessExtension();

            try {
                $uploadDir = $this->getParameter('kernel.project_dir').'/uploads/'.$directory;
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                
                $file->move($uploadDir, $newFilename);
                
                // Construit le nom du setter : 'logo' devient 'setLogo', 'justificatif' devient 'setJustificatif'
                $setter = 'set' . ucfirst($property);
                $entity->$setter($newFilename);
            } catch (FileException $e) {
                $this->addFlash('error', 'Une erreur est survenue lors du téléversement du fichier.');
            }
        }
    }
}