<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // erreur de connexion éventuelle (lue une seule fois depuis la session)
        $error = $authenticationUtils->getLastAuthenticationError();
        // dernier email saisi, pour pré-remplir le champ
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    /**
     * Après la connexion, chaque rôle est envoyé vers son espace.
     * (Si l'utilisateur voulait ouvrir une page protégée, Symfony l'y renvoie directement.)
     */
    #[Route(path: '/apres-connexion', name: 'app_apres_connexion')]
    #[IsGranted('ROLE_USER')]
    public function apresConnexion(): Response
    {
        if ($this->isGranted(User::ROLE_SUPER_ADMIN)) {
            return $this->redirect('/plateforme');
        }

        if ($this->isGranted(User::ROLE_CABINET)) {
            return $this->redirect('/cabinet');
        }

        return $this->redirect('/patient');
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('Cette méthode est interceptée par le firewall (clé logout).');
    }
}