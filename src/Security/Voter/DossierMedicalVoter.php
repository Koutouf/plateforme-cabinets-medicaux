<?php

namespace App\Security\Voter;

use App\Entity\DossierMedical;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class DossierMedicalVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return 'DOSSIER_ACCES' === $attribute && $subject instanceof DossierMedical;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if (in_array('ROLE_CABINET', $user->getRoles(), true)) {
            return null !== $user->getCabinet() && $subject->getCabinet() === $user->getCabinet();
        }

        return $subject->getPatient() === $user;
    }
}