<?php

namespace App\Tests\Unit\Entity;

use App\Entity\Indisponibilite;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IndisponibiliteTest extends TestCase
{
    /** Indisponibilité de 10h à 12h */
    private function indisponibilite(): Indisponibilite
    {
        return (new Indisponibilite())
            ->setDateHeureDebut(new \DateTimeImmutable('2027-01-10 10:00'))
            ->setDateHeureFin(new \DateTimeImmutable('2027-01-10 12:00'));
    }

    public static function cas(): array
    {
        return [
            'partiel au début' => ['09:30', '10:30', true],
            'partiel à la fin' => ['11:30', '12:30', true],
            'inclus'           => ['10:30', '11:00', true],
            'englobant'        => ['09:00', '13:00', true],
            'identique'        => ['10:00', '12:00', true],
            'adjacent avant'   => ['09:30', '10:00', false],
            'adjacent après'   => ['12:00', '12:30', false],
            'bien avant'       => ['08:00', '09:00', false],
        ];
    }

    #[DataProvider('cas')]
    public function testChevauche(string $debut, string $fin, bool $attendu): void
    {
        $this->assertSame($attendu, $this->indisponibilite()->chevauche(
            new \DateTimeImmutable("2027-01-10 $debut"),
            new \DateTimeImmutable("2027-01-10 $fin"),
        ));
    }
}