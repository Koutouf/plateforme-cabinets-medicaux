<?php

namespace App\Service;

/**
 * Mémorise l'ID du cabinet connecté pour la durée de la requête.
 */
class TenantContext
{
    private ?int $cabinetId = null;

    public function setCabinetId(?int $id): void
    {
        $this->cabinetId = $id;
    }

    public function getCabinetId(): ?int
    {
        return $this->cabinetId;
    }

    public function isEnabled(): bool
    {
        return $this->cabinetId !== null;
    }
}