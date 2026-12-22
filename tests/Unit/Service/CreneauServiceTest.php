<?php

namespace App\Tests\Unit\Service;

use App\Entity\Indisponibilite;
use App\Entity\RendezVous;
use App\Repository\RendezVousRepository;
use App\Service\CreneauService;
use PHPUnit\Framework\TestCase;

/**
 * Cas limites du calcul des créneaux (demandés par le cahier des charges).
 * On teste calculer() : pas de base de données, tout est en mémoire.
 */
class CreneauServiceTest extends TestCase
{
    private CreneauService $service;
    private \DateTimeImmutable $jour;
    private \DateTimeImmutable $laVeille;

    protected function setUp(): void
    {
        $this->service = new CreneauService($this->createStub(RendezVousRepository::class));
        $this->jour = new \DateTimeImmutable('2030-03-12');          // un mardi dans le futur
        $this->laVeille = new \DateTimeImmutable('2030-03-11 18:00'); // "maintenant" = la veille au soir
    }

    private function h(string $heure): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2030-03-12 '.$heure);
    }

    /** @param list<\DateTimeImmutable> $creneaux */
    private function heures(array $creneaux): array
    {
        return array_map(fn (\DateTimeImmutable $c) => $c->format('H:i'), $creneaux);
    }

    private function indispo(string $debut, string $fin): Indisponibilite
    {
        return (new Indisponibilite())->setDateHeureDebut($this->h($debut))->setDateHeureFin($this->h($fin));
    }

    private function rdv(string $debut, ?string $fin = null): RendezVous
    {
        $debutDate = $this->h($debut);

        return (new RendezVous())
            ->setDateHeureDebut($debutDate)
            ->setDateHeureFin($fin ? $this->h($fin) : $debutDate->modify('+30 minutes'));
    }

    public function testJourneeLibreDonne16CreneauxDe9hA16h30(): void
    {
        $creneaux = $this->heures($this->service->calculer($this->jour, [], [], $this->laVeille));

        $this->assertCount(16, $creneaux);
        $this->assertSame('09:00', $creneaux[0]);
        $this->assertSame('16:30', $creneaux[15]);
        $this->assertNotContains('17:00', $creneaux); // fermeture : pas de créneau qui déborde
    }

    public function testIndisponibiliteRetireLesCreneauxCouverts(): void
    {
        $creneaux = $this->heures($this->service->calculer($this->jour, [$this->indispo('14:00', '17:00')], [], $this->laVeille));

        $this->assertCount(10, $creneaux);
        $this->assertNotContains('14:00', $creneaux);
        $this->assertNotContains('16:30', $creneaux);
        $this->assertContains('13:30', $creneaux); // se termine pile à 14:00 : reste libre
    }

    public function testIndisponibilitePartielleBloqueLesDeuxCreneauxTouches(): void
    {
        $creneaux = $this->heures($this->service->calculer($this->jour, [$this->indispo('10:15', '10:45')], [], $this->laVeille));

        $this->assertNotContains('10:00', $creneaux);
        $this->assertNotContains('10:30', $creneaux);
        $this->assertContains('09:30', $creneaux);
        $this->assertContains('11:00', $creneaux);
    }

    public function testIndisponibiliteQuiFinitA9hNeBloqueRien(): void
    {
        $creneaux = $this->service->calculer($this->jour, [$this->indispo('07:00', '09:00')], [], $this->laVeille);

        $this->assertCount(16, $creneaux);
    }

    public function testRendezVousActifOccupeSonCreneau(): void
    {
        $creneaux = $this->heures($this->service->calculer($this->jour, [], [$this->rdv('10:00')], $this->laVeille));

        $this->assertCount(15, $creneaux);
        $this->assertNotContains('10:00', $creneaux);
    }

    public function testRendezVousAnnuleLibereLeCreneau(): void
    {
        $rdv = $this->rdv('10:00');
        $rdv->annuler();

        $creneaux = $this->heures($this->service->calculer($this->jour, [], [$rdv], $this->laVeille));

        $this->assertContains('10:00', $creneaux);
    }

    public function testCreneauxPassesNonProposes(): void
    {
        $maintenant = $this->h('12:10');

        $creneaux = $this->heures($this->service->calculer($this->jour, [], [], $maintenant));

        $this->assertSame('12:30', $creneaux[0]);
        $this->assertNotContains('12:00', $creneaux);
    }

    public function testJourneeEntierementIndisponibleDonneAucunCreneau(): void
    {
        $creneaux = $this->service->calculer($this->jour, [$this->indispo('00:00', '23:59')], [], $this->laVeille);

        $this->assertSame([], $creneaux);
    }
}
