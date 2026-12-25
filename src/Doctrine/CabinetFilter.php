<?php

namespace App\Doctrine;

use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Filter\SQLFilter;

/**
 * Ajoute automatiquement "WHERE cabinet_id = X" aux requêtes des entités tenant.
 * User est volontairement exclu : un gérant doit lire les patients de son cabinet
 * via les rendez-vous, pas via user.cabinet_id (qui est NULL pour un patient).
 */
class CabinetFilter extends SQLFilter
{
    private const TENANT_ENTITIES = [
        'Medecin',
        'RendezVous',
        'DossierMedical',
        'Medicament',
        'Ordonnance',
        'Abonnement',
    ];

    public function addFilterConstraint(ClassMetadata $targetEntity, $targetTableAlias): string
    {
        $shortName = substr(strrchr($targetEntity->getName(), '\\'), 1);

        if (!in_array($shortName, self::TENANT_ENTITIES, true)) {
            return '';
        }

        if (!$targetEntity->hasField('cabinet') && !$targetEntity->hasAssociation('cabinet')) {
            return '';
        }

        $cabinetId = $this->getParameter('cabinet_id');
        if (!$cabinetId) {
            return '';
        }

        return $targetTableAlias . '.cabinet_id = ' . $cabinetId;
    }
}