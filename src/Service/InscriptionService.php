<?php

namespace App\Service;

use App\Entity\User;
use App\Security\EmailVerifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Inscription d'un utilisateur : hachage du mot de passe, rôle, enregistrement
 * et envoi de l'email de confirmation.
 *
 * Réutilisable par le Binôme C pour le gérant :
 *     $inscriptionService->inscrire($gerant, $motDePasse, User::ROLE_CABINET);
 * (penser à faire $gerant->setCabinet($cabinet) avant l'appel)
 */
class InscriptionService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
        private EmailVerifier $emailVerifier,
        private TranslatorInterface $translator,
    ) {
    }

    public function inscrire(User $user, string $motDePasseEnClair, string $role = User::ROLE_PATIENT): void
    {
        $user->setRoles([$role]);
        $user->setPassword($this->passwordHasher->hashPassword($user, $motDePasseEnClair));
        $user->setIsVerified(false);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $this->envoyerEmailConfirmation($user);
    }

    public function envoyerEmailConfirmation(User $user): void
    {
        $this->emailVerifier->sendEmailConfirmation(
            'app_verify_email',
            $user,
            (new TemplatedEmail())
                ->from(new Address('noreply@cabinets-medicaux.test', 'Plateforme Cabinets Medicaux'))
                ->to((string) $user->getEmail())
                ->subject($this->translator->trans('Confirmez votre adresse email'))
                ->locale($this->translator->getLocale())
                ->htmlTemplate('registration/confirmation_email.html.twig')
                ->context(['prenom' => $user->getPrenom()])
        );
    }
}
