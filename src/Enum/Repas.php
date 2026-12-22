<?php

namespace App\Enum;

enum Repas: string
{
    case AVANT = 'AVANT';
    case APRES = 'APRES';

    public function libelle(): string
    {
        return match ($this) {
            self::AVANT => 'Avant le repas',
            self::APRES => 'Après le repas',
        };
    }
}
