<?php

namespace App\DataFixtures;

use App\Entity\Abonnement;
use App\Entity\Cabinet;
use App\Entity\PlanAbonnement;
use App\Entity\Specialite;
use App\Enum\StatutAbonnement;
use App\Enum\StatutCabinet;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class PlateformeFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // nom => [prix, médecins max, rendez-vous par mois]
        $plans = [];
        foreach (['Gratuit' => ['0.00', 1, 20], 'Standard' => ['49.00', 5, 200], 'Premium' => ['99.00', 20, 1000]] as $nom => [$prix, $medecins, $rdv]) {
            $plans[$nom] = (new PlanAbonnement())
                ->setNom($nom)
                ->setPrixMensuel($prix)
                ->setNbMedecinsMax($medecins)
                ->setNbRdvParMois($rdv);
            $manager->persist($plans[$nom]);
        }

        // référence => [spécialité, nom, slug, ville, plan]
        $cabinets = [
            'cabinet-cardio' => ['Cardiologie', 'Cabinet du Coeur', 'cabinet-du-coeur', 'Tunis', 'Standard'],
            'cabinet-dermato' => ['Dermatologie', 'Cabinet Dermis', 'cabinet-dermis', 'La Marsa', 'Gratuit'],
            'cabinet-pediatrie' => ['Pédiatrie', 'Cabinet des Petits', 'cabinet-des-petits', 'Sousse', 'Premium'],
        ];

        foreach ($cabinets as $reference => [$nomSpecialite, $nom, $slug, $ville, $plan]) {
            $specialite = (new Specialite())->setNom($nomSpecialite);
            $manager->persist($specialite);

            // Données fictives
            $cabinet = (new Cabinet())
                ->setNom($nom)
                ->setSlug($slug)
                ->setAdresse('1 rue de la Santé')
                ->setVille($ville)
                ->setTelephone('00000000')
                ->setEmail($slug.'@example.com')
                ->setNumeroOrdre('TEST-'.$slug)
                ->setStatut(StatutCabinet::VALIDE)
                ->setDateValidation(new \DateTimeImmutable())
                ->setSpecialite($specialite);
            $manager->persist($cabinet);

            $abonnement = (new Abonnement())
                ->setDateDebut(new \DateTimeImmutable('today'))
                ->setDateFin(new \DateTimeImmutable('+1 year'))
                ->setStatut(StatutAbonnement::ACTIF)
                ->setMontant($plans[$plan]->getPrixMensuel())
                ->setCabinet($cabinet)
                ->setPlanAbonnement($plans[$plan]);
            $manager->persist($abonnement);

            // Pour les autres binômes : getReference('cabinet-cardio', Cabinet::class)
            $this->addReference($reference, $cabinet);
        }

        $manager->flush();
    }
}