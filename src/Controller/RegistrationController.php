<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Repository\UserRepository;
use App\Security\EmailVerifier;
use App\Service\InscriptionService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

class RegistrationController extends AbstractController
{
    public function __construct(
        private InscriptionService $inscriptionService,
        private EmailVerifier $emailVerifier,
    ) {
    }

    #[Route('/inscription', name: 'app_register')]
    public function register(Request $request): Response
    {
        // déjà connecté : pas besoin de s'inscrire
        if ($this->getUser()) {
            return $this->redirectToRoute('app_apres_connexion');
        }

        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $motDePasse */
            $motDePasse = $form->get('plainPassword')->getData();

            $this->inscriptionService->inscrire($user, $motDePasse, User::ROLE_PATIENT);

            $this->addFlash('success', 'Votre compte a été créé. Cliquez sur le lien reçu par email pour l\'activer.');

            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }

    #[Route('/verifier-email', name: 'app_verify_email')]
    public function verifyUserEmail(Request $request, UserRepository $userRepository): Response
    {
        $id = $request->query->get('id');
        $user = null !== $id ? $userRepository->find($id) : null;

        if (null === $user) {
            $this->addFlash('danger', 'Le lien de confirmation est invalide ou a expiré.');

            return $this->redirectToRoute('app_login');
        }

        try {
            // vérifie la signature et l'expiration du lien, puis passe isVerified à true
            $this->emailVerifier->handleEmailConfirmation($request, $user);
        } catch (VerifyEmailExceptionInterface) {
            $this->addFlash('danger', 'Le lien de confirmation est invalide ou a expiré.');

            return $this->redirectToRoute('app_login');
        }

        $this->addFlash('success', 'Votre adresse email est confirmée. Vous pouvez maintenant vous connecter.');

        return $this->redirectToRoute('app_login');
    }
}
