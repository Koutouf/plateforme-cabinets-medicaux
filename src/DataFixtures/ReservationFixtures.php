<?php

namespace App\DataFixtures;

use App\Entity\Cabinet;
use App\Entity\Indisponibilite;
use App\Entity\Medecin;
use App\Entity\RendezVous;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Fixtures du Binôme A : gérants, patients, médecins, indisponibilités et rendez-vous.
 *
 * Références disponibles pour le Binôme B :
 *   patient-1 à patient-5, gerant-cardio, gerant-dermato, gerant-pediatrie,
 *   medecin-cardio-1, medecin-cardio-2, medecin-dermato-1, medecin-pediatrie-1, medecin-pediatrie-2,
 *   rdv-confirme-1 (cardio), rdv-termine-1 (cardio), rdv-termine-2 (dermato)
 *
 * Mot de passe de tous les comptes de test : Test1234!
 */
class ReservationFixtures extends Fixture implements DependentFixtureInterface
{
    public const MOT_DE_PASSE = 'Test1234!';

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function getDependencies(): array
    {
        return [PlateformeFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        // 1. Un gérant par cabinet (références créées par le Binôme C)
        $gerants = [
            'cardio' => 'cabinet-cardio',
            'dermato' => 'cabinet-dermato',
            'pediatrie' => 'cabinet-pediatrie',
        ];
        foreach ($gerants as $code => $refCabinet) {
            $gerant = $this->creerUser("gerant.$code@example.com", 'Gérant', ucfirst($code), [User::ROLE_CABINET]);
            $gerant->setCabinet($this->getReference($refCabinet, Cabinet::class));
            $manager->persist($gerant);
            $this->addReference("gerant-$code", $gerant);
        }

        // 2. Cinq patients (un compte unique valable pour tous les cabinets)
        $patients = [];
        $identites = [
            ['Ben Ali', 'Sami', '1990-04-12'],
            ['Trabelsi', 'Meriem', '1985-09-30'],
            ['Haddad', 'Youssef', '2001-01-15'],
            ['Chaouch', 'Amira', '1978-06-02'],
            ['Kefi', 'Omar', '1995-11-23'],
        ];
        foreach ($identites as $i => [$nom, $prenom, $naissance]) {
            $patient = $this->creerUser('patient'.($i + 1).'@example.com', $nom, $prenom, [User::ROLE_PATIENT]);
            $patient->setTelephone('+216 2000000'.($i + 1));
            $patient->setDateNaissance(new \DateTimeImmutable($naissance));
            $manager->persist($patient);
            $this->addReference('patient-'.($i + 1), $patient);
            $patients[] = $patient;
        }

        // 3. Médecins, dans les quotas des plans (Gratuit = 1 médecin, Standard = 5, Premium = élevé)
        $listeMedecins = [
            'medecin-cardio-1' => ['cabinet-cardio', 'Gharbi', 'Amine', 'Cardiologue, spécialiste de l\'hypertension.'],
            'medecin-cardio-2' => ['cabinet-cardio', 'Jlassi', 'Leila', 'Cardiologue, rythmologie et échographie cardiaque.'],
            'medecin-dermato-1' => ['cabinet-dermato', 'Mansour', 'Ines', 'Dermatologue, dermatologie générale et esthétique.'],
            'medecin-pediatrie-1' => ['cabinet-pediatrie', 'Jaziri', 'Karim', 'Pédiatre, suivi du nourrisson.'],
            'medecin-pediatrie-2' => ['cabinet-pediatrie', 'Saidi', 'Nour', 'Pédiatre, allergologie de l\'enfant.'],
        ];
        $medecins = [];
        foreach ($listeMedecins as $ref => [$refCabinet, $nom, $prenom, $bio]) {
            $medecin = (new Medecin())
                ->setNom($nom)
                ->setPrenom($prenom)
                ->setBiographie($bio)
                ->setEmail(strtolower($prenom.'.'.$nom).'@example.com')
                ->setCabinet($this->getReference($refCabinet, Cabinet::class));

            // Deux indisponibilités : une formation dans 3 jours (14h-17h) et un congé dans 10 jours (journée entière)
            $medecin->addIndisponibilite((new Indisponibilite())
                ->setDateHeureDebut($this->jour(3, '14:00'))
                ->setDateHeureFin($this->jour(3, '17:00'))
                ->setMotif('Formation'));
            $medecin->addIndisponibilite((new Indisponibilite())
                ->setDateHeureDebut($this->jour(10, '00:00'))
                ->setDateHeureFin($this->jour(11, '00:00'))
                ->setMotif('Congé'));

            $manager->persist($medecin);
            $this->addReference($ref, $medecin);
            $medecins[$ref] = $medecin;
        }

        // 4. Rendez-vous dans tous les statuts, passés et futurs
        $n = 0;
        foreach ($medecins as $refMedecin => $medecin) {
            $p = fn (int $decalage) => $patients[($n + $decalage) % count($patients)];

            // passé, terminé
            $termine = $this->rdv($medecin, $p(0), $this->jour(-7, '10:00'), 'Consultation de contrôle');
            $termine->confirmer();
            $termine->terminer();
            $manager->persist($termine);

            // futur, confirmé
            $confirme = $this->rdv($medecin, $p(1), $this->jour(2, '09:30'), 'Première consultation');
            $confirme->confirmer();
            $manager->persist($confirme);

            // futur, en attente de confirmation par le cabinet
            $manager->persist($this->rdv($medecin, $p(2), $this->jour(5, '11:00'), 'Douleurs récurrentes'));

            // futur, annulé (libère le créneau)
            $annule = $this->rdv($medecin, $p(3), $this->jour(6, '15:00'), 'Bilan annuel');
            $annule->annuler();
            $manager->persist($annule);

            if ('medecin-cardio-1' === $refMedecin) {
                $this->addReference('rdv-termine-1', $termine);
                $this->addReference('rdv-confirme-1', $confirme);

                // dans moins de 24 h : son annulation par le patient doit être refusée
                $bientot = new \DateTimeImmutable(date('Y-m-d H:00:00', strtotime('+3 hours')));
                $proche = $this->rdv($medecin, $patients[0], $bientot, 'Rendez-vous proche (test des 24 h)');
                $proche->confirmer();
                $manager->persist($proche);
            }
            if ('medecin-dermato-1' === $refMedecin) {
                $this->addReference('rdv-termine-2', $termine);
            }

            ++$n;
        }

        $manager->flush();
    }

    private function creerUser(string $email, string $nom, string $prenom, array $roles): User
    {
        $user = (new User())
            ->setEmail($email)
            ->setNom($nom)
            ->setPrenom($prenom)
            ->setRoles($roles)
            ->setIsVerified(true);
        $user->setPassword($this->hasher->hashPassword($user, self::MOT_DE_PASSE));

        return $user;
    }

    private function rdv(Medecin $medecin, User $patient, \DateTimeImmutable $debut, string $motif): RendezVous
    {
        return (new RendezVous())
            ->setMedecin($medecin)
            ->setPatient($patient)
            ->setDateHeureDebut($debut)
            ->setDateHeureFin($debut->modify('+30 minutes'))
            ->setMotif($motif);
    }

    /** Date relative à aujourd'hui, par exemple jour(3, '14:00') = dans 3 jours à 14 h. */
    private function jour(int $decalage, string $heure): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('today '.$heure))->modify(sprintf('%+d days', $decalage));
    }
}
