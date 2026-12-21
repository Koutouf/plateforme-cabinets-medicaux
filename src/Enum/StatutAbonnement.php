<?php

namespace App\Enum;

enum StatutAbonnement: string
{
    case EN_ATTENTE = 'EN_ATTENTE';
    case ACTIF = 'ACTIF';
    case EXPIRE = 'EXPIRE';
    case ANNULE = 'ANNULE';
}
