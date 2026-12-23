<?php

namespace App\Tests\Functional;

use App\Entity\Medecin;
use App\Entity\RendezVous;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Les démonstrations de sécurité du Binôme A (cahier des charges, section 4.3 et 5.4).
 *
 * Prérequis (base de test chargée avec les fixtures) :
 *   php bin/console doctrine:database:create --env=test --if-not-exists
 *   php bin/console doctrine:schema:update --env=test --force
 *   php bin/console doctrine:fixtures:load --env=test -n
 */
class DemoSecuriteTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    private function utilisateur(string $email): User
    {
        return static::getContainer()->get(UserRepository::class)->findOneBy(['email' => $email]);
    }

    private function medecinDe(string $emailGerant): Medecin
    {
        return $this->em->getRepository(Medecin::class)->findOneBy(['cabinet' => $this->utilisateur($emailGerant)->getCabinet()]);
    }

    // ---------- Contrôle d'accès ----------

    public function testVisiteurRedirigeVersLaConnexion(): void
    {
        $this->client->request('GET', '/patient');

        $this->assertResponseRedirects('/login');
    }

    public function testPatientNePeutPasOuvrirCabinet(): void
    {
        $this->client->loginUser($this->utilisateur('patient1@example.com'));
        $this->client->request('GET', '/cabinet');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testGerantNePeutPasModifierUnMedecinDunAutreCabinet(): void
    {
        $medecinDermato = $this->medecinDe('gerant.dermato@example.com');

        $this->client->loginUser($this->utilisateur('gerant.cardio@example.com'));
        $this->client->request('GET', '/cabinet/medecins/'.$medecinDermato->getId().'/modifier');

        $this->assertResponseStatusCodeSame(404);
    }

    // ---------- Connexion ----------

    public function testMessageGeneriqueEmailInconnuOuMotDePasseFaux(): void
    {
        $this->client->setServerParameter('REMOTE_ADDR', '10.0.0.'.random_int(1, 250));

        $messages = [];
        foreach (['patient1@example.com', 'inconnu'.random_int(1, 99999).'@example.com'] as $email) {
            $crawler = $this->client->request('GET', '/login');
            $this->client->submit($crawler->selectButton('Se connecter')->form([
                '_username' => $email,
                '_password' => 'MauvaisMotDePasse!',
            ]));
            $crawler = $this->client->followRedirect();
            $messages[] = trim($crawler->filter('.invalid-feedback')->text());
        }

        // même message dans les deux cas : on ne peut pas deviner quels emails existent
        $this->assertSame($messages[0], $messages[1]);
    }

    public function testForceBruteBloqueeApres5Essais(): void
    {
        // IP au hasard : le compteur du limiteur repart de zéro à chaque lancement du test
        $this->client->setServerParameter('REMOTE_ADDR', '10.1.'.random_int(1, 250).'.'.random_int(1, 250));

        for ($i = 0; $i < 5; ++$i) {
            $crawler = $this->client->request('GET', '/login');
            $this->client->submit($crawler->selectButton('Se connecter')->form([
                '_username' => 'patient3@example.com',
                '_password' => 'Faux'.$i,
            ]));
        }

        // 6e essai avec le BON mot de passe : toujours refusé
        $crawler = $this->client->request('GET', '/login');
        $this->client->submit($crawler->selectButton('Se connecter')->form([
            '_username' => 'patient3@example.com',
            '_password' => 'Test1234!',
        ]));
        $this->client->followRedirect();

        $this->assertSelectorTextContains('.alert-danger', 'tentatives');
        $this->assertNull(static::getContainer()->get('security.token_storage')->getToken()?->getUser());
    }

    // ---------- Réservation ----------

    public function testCreneauEnIndisponibiliteNonPropose(): void
    {
        // fixtures : chaque médecin est indisponible à J+3 de 14:00 à 17:00
        $medecin = $this->medecinDe('gerant.cardio@example.com');
        $jour = (new \DateTimeImmutable('+3 days'))->format('Y-m-d');

        $this->client->loginUser($this->utilisateur('patient1@example.com'));
        $this->client->request('GET', '/patient/reserver/medecin/'.$medecin->getId().'/creneaux?jour='.$jour);

        $heures = array_column(json_decode($this->client->getResponse()->getContent(), true)['creneaux'], 'heure');
        $this->assertNotContains('14:00', $heures);
        $this->assertNotContains('16:30', $heures);
    }

    public function testDoubleReservationRefusee(): void
    {
        $medecin = $this->medecinDe('gerant.cardio@example.com');
        $this->client->loginUser($this->utilisateur('patient4@example.com'));

        // premier créneau libre dans 40 jours
        $jour = (new \DateTimeImmutable('+40 days'))->format('Y-m-d');
        $this->client->request('GET', '/patient/reserver/medecin/'.$medecin->getId().'/creneaux?jour='.$jour);
        $creneaux = json_decode($this->client->getResponse()->getContent(), true)['creneaux'];
        $this->assertNotEmpty($creneaux);
        $debut = $creneaux[0]['valeur'];

        $crawler = $this->client->request('GET', '/patient/reserver/medecin/'.$medecin->getId());
        $token = $crawler->filter('input[name=_token]')->attr('value');

        // 1re réservation : acceptée
        $this->client->request('POST', '/patient/reserver/medecin/'.$medecin->getId(), ['_token' => $token, 'debut' => $debut]);
        $this->assertResponseRedirects('/patient');

        // 2e réservation du MÊME créneau : refusée
        $this->client->request('POST', '/patient/reserver/medecin/'.$medecin->getId(), ['_token' => $token, 'debut' => $debut]);
        $this->assertResponseRedirects('/patient/reserver/medecin/'.$medecin->getId());
    }

    public function testContrainteUniqueEmpecheDeuxRdvSimultanes(): void
    {
        // Simule deux requêtes simultanées qui auraient passé la vérification en même temps :
        // c'est la base de données (index unique medecin + créneau) qui refuse la 2e.
        $medecin = $this->medecinDe('gerant.cardio@example.com');
        $debut = (new \DateTimeImmutable('+50 days'))->setTime(11, 0);

        $connexion = $this->em->getConnection();
        $connexion->beginTransaction();
        try {
            foreach (['patient1@example.com', 'patient2@example.com'] as $email) {
                $this->em->persist((new RendezVous())
                    ->setPatient($this->utilisateur($email))
                    ->setMedecin($medecin)
                    ->setDateHeureDebut($debut)
                    ->setDateHeureFin($debut->modify('+30 minutes')));
            }
            $this->expectException(UniqueConstraintViolationException::class);
            $this->em->flush();
        } finally {
            $connexion->rollBack(); // on ne laisse rien en base
        }
    }

    public function testPatientNePeutPasAnnulerLeRdvDunAutre(): void
    {
        $autre = $this->utilisateur('patient2@example.com');
        $rdv = $this->em->getRepository(RendezVous::class)->findOneBy(['patient' => $autre]);

        $this->client->loginUser($this->utilisateur('patient1@example.com'));
        $this->client->request('POST', '/patient/rendez-vous/'.$rdv->getId().'/annuler', ['_token' => 'peu-importe']);

        $this->assertResponseStatusCodeSame(403);
    }

    // ---------- Upload ----------

    public function testFichierPhpRefuseCommePhoto(): void
    {
        $medecin = $this->medecinDe('gerant.cardio@example.com');
        $this->client->loginUser($this->utilisateur('gerant.cardio@example.com'));

        $faux = tempnam(sys_get_temp_dir(), 'php');
        file_put_contents($faux, '<?php echo "pirate"; ?>');

        $crawler = $this->client->request('GET', '/cabinet/medecins/'.$medecin->getId().'/modifier');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form['medecin[photoFichier]']->upload($faux);
        $this->client->submit($form);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSelectorTextContains('.invalid-feedback', 'JPG, PNG ou WEBP');
    }
}
