<?php

namespace App\Tests\Functional;

use App\Entity\Cabinet;
use App\Entity\Specialite;
use App\Enum\StatutCabinet;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Recherche publique de médecins (cahier des charges, 3.2). Mêmes prérequis que DemoSecuriteTest.
 */
class RechercheMedecinTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    /** @return list<string> noms affichés */
    private function rechercher(array $criteres): array
    {
        $crawler = $this->client->request('GET', '/medecins', $criteres);
        $this->assertResponseIsSuccessful();

        return $crawler->filter('.carte-medecin h2')->each(fn ($h) => $h->text());
    }

    public function testParNomPrenomOuNomComplet(): void
    {
        foreach (['gharb', 'Amine', 'Amine Gharbi', 'Gharbi Amine', 'Dr Amine Gharbi'] as $saisie) {
            $this->assertSame(['Dr Amine Gharbi'], $this->rechercher(['nom' => $saisie]), $saisie);
        }
        $this->assertSame([], $this->rechercher(['nom' => 'Amine Jlassi']));
    }

    public function testCaracteresSpeciauxSansEffet(): void
    {
        // % et _ sont des jokers SQL : ils doivent être cherchés comme du texte
        foreach (['%', '_', '!', "' OR 1=1 --"] as $saisie) {
            $this->assertSame([], $this->rechercher(['nom' => $saisie]), $saisie);
        }
    }

    public function testParSpecialite(): void
    {
        $specialite = $this->em->getRepository(Specialite::class)->findOneBy(['nom' => 'Dermatologie']);

        $this->assertSame(['Dr Ines Mansour'], $this->rechercher(['specialite' => $specialite->getId()]));
    }

    public function testParDisponibilite(): void
    {
        // fixtures : tous les médecins sont en congé à J+10
        $this->assertSame([], $this->rechercher(['nom' => 'Gharbi', 'date' => (new \DateTimeImmutable('+10 days'))->format('Y-m-d')]));
        $this->assertCount(1, $this->rechercher(['nom' => 'Gharbi', 'date' => (new \DateTimeImmutable('+12 days'))->format('Y-m-d')]));
    }

    public function testDateInvalideSignalee(): void
    {
        $this->rechercher(['date' => '2020-01-01']);

        $this->assertSelectorExists('.alert-warning');
    }

    public function testMedecinDunCabinetNonValideCache(): void
    {
        $this->client->disableReboot(); // même connexion pour le test et la page, pour tout annuler à la fin
        $connexion = $this->em->getConnection();
        $connexion->beginTransaction();
        try {
            $this->em->getRepository(Cabinet::class)->findOneBy(['slug' => 'cabinet-dermis'])->setStatut(StatutCabinet::EN_ATTENTE);
            $this->em->flush();

            $this->assertSame([], $this->rechercher(['nom' => 'Mansour']));
        } finally {
            $connexion->rollBack();
        }
    }
}
