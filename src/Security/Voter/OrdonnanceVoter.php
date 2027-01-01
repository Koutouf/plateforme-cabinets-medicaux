<?php

namespace App\Security\Voter;

use App\Entity\Ordonnance;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class OrdonnanceVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return 'ORDONNANCE_VOIR' === $attribute && $subject instanceof Ordonnance;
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

        return $subject->getRendezVous()->getPatient() === $user;
    }
}