<?php

namespace App\Security\Voter;

use App\Entity\RendezVous;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Qui peut voir / annuler un rendez-vous ?
 *  - VIEW   : le patient du RDV, ou le gérant du cabinet du RDV ;
 *  - CANCEL : le patient du RDV s'il reste plus de 24 h,
 *             ou le gérant du cabinet tant que le RDV est actif.
 *
 * TODO : faire hériter du TenantVoter du Binôme C quand il sera fusionné.
 *
 * @extends Voter<string, RendezVous>
 */
class RendezVousVoter extends Voter
{
    public const VIEW = 'RDV_VIEW';
    public const CANCEL = 'RDV_CANCEL';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::CANCEL], true) && $subject instanceof RendezVous;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        /** @var RendezVous $rdv */
        $rdv = $subject;
        $estLePatient = $rdv->getPatient()?->getId() === $user->getId();
        $estGerantDuCabinet = in_array(User::ROLE_CABINET, $user->getRoles(), true)
            && null !== $user->getCabinet()
            && $rdv->getCabinet()?->getId() === $user->getCabinet()->getId();

        return match ($attribute) {
            self::VIEW => $estLePatient || $estGerantDuCabinet,
            self::CANCEL => ($estLePatient && $rdv->estAnnulable()) || ($estGerantDuCabinet && $rdv->estActif()),
            default => false,
        };
    }
}
