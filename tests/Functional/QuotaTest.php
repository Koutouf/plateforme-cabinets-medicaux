<?php

namespace App\Tests\Functional;

use App\Entity\Abonnement;
use App\Entity\Medecin;
use App\Entity\PlanAbonnement;
use App\Entity\RendezVous;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Les pages du Binôme A appliquent le QuotaChecker du Binôme C. Mêmes prérequis que DemoSecuriteTest.
 */
class QuotaTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot(); // même connexion pour le test et la page, pour tout annuler à la fin
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->em->getConnection()->rollBack();
        parent::tearDown();
    }

    private function connecter(string $email): User
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
        $this->client->loginUser($user);

        return $user;
    }

    public function testAjoutMedecinRefuseQuandLePlanEstPlein(): void
    {
        $this->connecter('gerant.dermato@example.com'); // plan Gratuit : 1 médecin, déjà pris
        $this->client->request('GET', '/cabinet/medecins/nouveau');

        $this->assertResponseRedirects('/cabinet/medecins');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-danger', 'Quota de médecins atteint');
    }

    public function testAjoutMedecinAutoriseSousLeQuota(): void
    {
        $this->connecter('gerant.cardio@example.com'); // plan Standard : 2 médecins sur 5
        $this->client->request('GET', '/cabinet/medecins/nouveau');

        $this->assertResponseIsSuccessful();
    }

    public function testAbonnementPasEncoreCommenceNeComptePas(): void
    {
        $gerant = $this->connecter('gerant.cardio@example.com');
        $this->em->getRepository(Abonnement::class)->findOneBy(['cabinet' => $gerant->getCabinet()])
            ->setDateDebut(new \DateTimeImmutable('+5 days'));
        $this->em->flush();

        $this->client->request('GET', '/cabinet/medecins/nouveau');

        $this->assertResponseRedirects('/cabinet/medecins');
    }

    public function testReservationRefuseeQuandLeQuotaDuMoisEstAtteint(): void
    {
        $patient = $this->connecter('patient5@example.com');
        $medecin = $this->em->getRepository(Medecin::class)->findOneBy(['nom' => 'Mansour']);
        $url = '/patient/reserver/medecin/'.$medecin->getId();
        $token = $this->client->request('GET', $url)->filter('input[name=_token]')->attr('value');
        $avant = $this->em->getRepository(RendezVous::class)->count(['patient' => $patient->getId()]);

        $this->em->getRepository(PlanAbonnement::class)->findOneBy(['nom' => 'Gratuit'])->setNbRdvParMois(0);
        $this->em->flush();
        $this->client->request('POST', $url, ['_token' => $token, 'debut' => (new \DateTimeImmutable('+45 days'))->format('Y-m-d').'T10:00']);

        $this->assertResponseRedirects($url);
        $this->assertSame($avant, $this->em->getRepository(RendezVous::class)->count(['patient' => $patient->getId()]));
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.alert-danger', 'plus de rendez-vous');
    }
}
