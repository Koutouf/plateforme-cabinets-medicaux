<?php

namespace App\Tests\Unit\Entity;

use App\Entity\RendezVous;
use App\Enum\StatutRendezVous;
use PHPUnit\Framework\TestCase;

class RendezVousTest extends TestCase
{
    private function rdv(string $debut = '2027-01-10 10:00'): RendezVous
    {
        $d = new \DateTimeImmutable($debut);

        return (new RendezVous())
            ->setDateHeureDebut($d)
            ->setDateHeureFin($d->modify('+30 minutes'));
    }

    public function testNouveauRdvEstEnAttenteEtOccupeLeCreneau(): void
    {
        $rdv = $this->rdv();
        $this->assertSame(StatutRendezVous::EN_ATTENTE, $rdv->getStatut());
        $this->assertEquals($rdv->getDateHeureDebut(), $rdv->getCreneauActif());
    }

    public function testConfirmerPuisTerminer(): void
    {
        $rdv = $this->rdv();
        $rdv->confirmer();
        $this->assertSame(StatutRendezVous::CONFIRME, $rdv->getStatut());
        $rdv->terminer();
        $this->assertSame(StatutRendezVous::TERMINE, $rdv->getStatut());
    }

    public function testAnnulerLibereLeCreneau(): void
    {
        $rdv = $this->rdv();
        $rdv->annuler();
        $this->assertSame(StatutRendezVous::ANNULE, $rdv->getStatut());
        $this->assertNull($rdv->getCreneauActif());
    }

    public function testTerminerUnRdvEnAttenteEstInterdit(): void
    {
        $this->expectException(\LogicException::class);
        $this->rdv()->terminer();
    }

    public function testConfirmerUnRdvAnnuleEstInterdit(): void
    {
        $rdv = $this->rdv();
        $rdv->annuler();
        $this->expectException(\LogicException::class);
        $rdv->confirmer();
    }

    public function testAnnulerUnRdvTermineEstInterdit(): void
    {
        $rdv = $this->rdv();
        $rdv->confirmer();
        $rdv->terminer();
        $this->expectException(\LogicException::class);
        $rdv->annuler();
    }

    public function testAnnulableA25hMaisPasA23h(): void
    {
        $rdv = $this->rdv('2027-01-10 10:00');
        $this->assertTrue($rdv->estAnnulable(new \DateTimeImmutable('2027-01-09 09:00')));  // 25 h avant
        $this->assertFalse($rdv->estAnnulable(new \DateTimeImmutable('2027-01-09 11:00'))); // 23 h avant
    }

    public function testRdvAnnuleNestPlusAnnulable(): void
    {
        $rdv = $this->rdv('2027-01-10 10:00');
        $rdv->annuler();
        $this->assertFalse($rdv->estAnnulable(new \DateTimeImmutable('2027-01-01 10:00')));
    }
}