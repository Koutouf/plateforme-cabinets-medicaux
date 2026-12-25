<?php

namespace App\Controller\Cabinet;

use App\Entity\Cabinet;
use App\Entity\Medecin;
use App\Entity\User;

/**
 * Isolation multi-tenant côté gérant : on ne travaille QUE sur le cabinet du gérant connecté.
 * (Sera complété par le CabinetFilter / TenantVoter du Binôme C.)
 */
trait CabinetCourantTrait
{
    private function cabinetCourant(): Cabinet
    {
        $user = $this->getUser();
        if (!$user instanceof User || null === $user->getCabinet()) {
            throw $this->createAccessDeniedException('Aucun cabinet associé à ce compte.');
        }

        return $user->getCabinet();
    }

    /**
     * Un médecin d'un autre cabinet => 404 (on ne révèle même pas qu'il existe).
     */
    private function verifierMedecinDuCabinet(Medecin $medecin): void
    {
        if ($medecin->getCabinet()?->getId() !== $this->cabinetCourant()->getId()) {
            throw $this->createNotFoundException();
        }
    }
}
