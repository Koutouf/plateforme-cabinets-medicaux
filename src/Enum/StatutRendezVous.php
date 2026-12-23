<?php

namespace App\Enum;

enum StatutRendezVous: string
{
    case EN_ATTENTE = 'EN_ATTENTE';
    case CONFIRME = 'CONFIRME';
    case ANNULE = 'ANNULE';
    case TERMINE = 'TERMINE';

    public function libelle(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::CONFIRME => 'Confirmé',
            self::ANNULE => 'Annulé',
            self::TERMINE => 'Terminé',
        };
    }
}