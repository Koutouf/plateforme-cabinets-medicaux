<?php

namespace App\Enum;

enum Allergie: string
{
    case PENICILLINE = 'PENICILLINE';
    case ASPIRINE = 'ASPIRINE';
    case AINS = 'AINS';
    case SULFAMIDES = 'SULFAMIDES';
    case IODE = 'IODE';
    case LATEX = 'LATEX';
    case ARACHIDE = 'ARACHIDE';
    case LACTOSE = 'LACTOSE';

    public function libelle(): string
    {
        return match ($this) {
            self::PENICILLINE => 'Pénicilline',
            self::ASPIRINE => 'Aspirine',
            self::AINS => 'Anti-inflammatoires non stéroïdiens (AINS)',
            self::SULFAMIDES => 'Sulfamides',
            self::IODE => 'Iode',
            self::LATEX => 'Latex',
            self::ARACHIDE => 'Arachide',
            self::LACTOSE => 'Lactose',
        };
    }
}
