<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\ModifierMotDePasseFormType;
use App\Form\ProfilFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Profil de l'utilisateur connecté (patient, gérant ou super admin).
 * On travaille toujours sur $this->getUser() : impossible de modifier le profil d'un autre.
 */
#[Route('/profil')]
#[IsGranted('ROLE_USER')]
class ProfilController extends AbstractController
{
    #[Route('', name: 'app_profil', methods: ['GET', 'POST'])]
    public function profil(Request $request, EntityManagerInterface $entityManager): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $form = $this->createForm(ProfilFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Vos informations ont été mises à jour.');

            return $this->redirectToRoute('app_profil');
        }

        return $this->render('profil/profil.html.twig', [
            'profilForm' => $form,
        ]);
    }

    #[Route('/mot-de-passe', name: 'app_profil_mot_de_passe', methods: ['GET', 'POST'])]
    public function motDePasse(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        Security $security,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $form = $this->createForm(ModifierMotDePasseFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $nouveau */
            $nouveau = $form->get('nouveau')->get('plainPassword')->getData();

            $user->setPassword($passwordHasher->hashPassword($user, $nouveau));
            $entityManager->flush();

            // le mot de passe a changé : on renouvelle la connexion (nouvelle session)
            $security->login($user, 'form_login', 'main');

            $this->addFlash('success', 'Votre mot de passe a été modifié.');

            return $this->redirectToRoute('app_profil');
        }

        return $this->render('profil/mot_de_passe.html.twig', [
            'motDePasseForm' => $form,
        ]);
    }
}
