<?php

namespace App\Enum;

enum StatutCabinet: string
{
    case EN_ATTENTE = 'EN_ATTENTE';
    case VALIDE = 'VALIDE';
    case SUSPENDU = 'SUSPENDU';
    case REFUSE = 'REFUSE';

    public function peutPasserA(self $nouveau): bool
    {
        return \in_array($nouveau, match ($this) {
            self::EN_ATTENTE => [self::VALIDE, self::REFUSE],
            self::VALIDE => [self::SUSPENDU],
            self::SUSPENDU => [self::VALIDE],
            self::REFUSE => [],
        }, true);
    }
}
