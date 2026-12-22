<?php

namespace App\DataFixtures;

use App\Entity\Cabinet;
use App\Entity\DossierMedical;
use App\Entity\LigneOrdonnance;
use App\Entity\Medicament;
use App\Entity\Ordonnance;
use App\Entity\RendezVous;
use App\Enum\Allergie;
use App\Enum\GroupeSanguin;
use App\Enum\Repas;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Données d'exemple du domaine Médical (Binôme B).
 * Dépend des fixtures de réservation (patients, médecins, rendez-vous) et, par elles, de la plateforme (cabinets).
 */
class MedicalFixtures extends Fixture implements DependentFixtureInterface
{
    public function getDependencies(): array
    {
        return [ReservationFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        // 1. Catalogue de médicaments, propre à chaque cabinet
        // référence => [cabinet, désignation, DCI, dosage, forme, contre-indications]
        $catalogue = [
            'medicament-bisoprolol' => ['cabinet-cardio', 'Bisoprolol 5 mg', 'Bisoprolol', '5 mg', 'Comprimé', []],
            'medicament-atorvastatine' => ['cabinet-cardio', 'Atorvastatine 20 mg', 'Atorvastatine', '20 mg', 'Comprimé', []],
            'medicament-aspirine' => ['cabinet-cardio', 'Aspirine 75 mg', 'Acide acétylsalicylique', '75 mg', 'Comprimé', [Allergie::ASPIRINE, Allergie::AINS]],
            'medicament-amoxicilline' => ['cabinet-cardio', 'Amoxicilline 500 mg', 'Amoxicilline', '500 mg', 'Gélule', [Allergie::PENICILLINE]],
            'medicament-creme' => ['cabinet-dermato', 'Crème hydratante Dermis', 'Urée', '10 %', 'Crème', []],
            'medicament-amoxicilline-dermato' => ['cabinet-dermato', 'Amoxicilline 1 g', 'Amoxicilline', '1 g', 'Comprimé', [Allergie::PENICILLINE]],
            'medicament-paracetamol' => ['cabinet-pediatrie', 'Paracétamol sirop', 'Paracétamol', '120 mg/5 ml', 'Sirop', []],
            'medicament-ibuprofene' => ['cabinet-pediatrie', 'Ibuprofène sirop', 'Ibuprofène', '100 mg/5 ml', 'Sirop', [Allergie::AINS, Allergie::ASPIRINE]],
        ];
        $medicaments = [];
        foreach ($catalogue as $reference => [$refCabinet, $designation, $dci, $dosage, $forme, $contreIndications]) {
            $medicament = (new Medicament())
                ->setDesignation($designation)
                ->setDci($dci)
                ->setDosage($dosage)
                ->setForme($forme)
                ->setDescription('Médicament d\'exemple pour la démonstration.')
                ->setContreIndications($contreIndications ?: null)
                ->setCabinet($this->getReference($refCabinet, Cabinet::class));
            $manager->persist($medicament);
            $this->addReference($reference, $medicament);
            $medicaments[$reference] = $medicament;
        }

        // 2. Rendez-vous créés par les fixtures de réservation (le patient et le cabinet en découlent)
        $rdvTermine1 = $this->getReference('rdv-termine-1', RendezVous::class);
        $rdvConfirme1 = $this->getReference('rdv-confirme-1', RendezVous::class);
        $rdvTermine2 = $this->getReference('rdv-termine-2', RendezVous::class);

        // 3. Dossiers médicaux (un seul par couple patient + cabinet)
        // Patient du rendez-vous confirmé : allergie à la pénicilline, pour la démonstration de l'alerte
        $dossierAllergique = (new DossierMedical())
            ->setPatient($rdvConfirme1->getPatient())
            ->setCabinet($rdvConfirme1->getCabinet())
            ->setGroupeSanguin(GroupeSanguin::A_POSITIF)
            ->setAllergies([Allergie::PENICILLINE])
            ->setAntecedentsMedicaux('Hypertension artérielle traitée.')
            ->setTraitementsEnCours('Aucun traitement en cours.')
            ->setFacteursRisque('Sédentarité, antécédents familiaux cardiaques.')
            ->setPoids(82.0)
            ->setTaille(176.0)
            ->setNotes('Allergie à la pénicilline : ne pas prescrire de bêta-lactamines.');
        $manager->persist($dossierAllergique);
        $this->addReference('dossier-allergique', $dossierAllergique);

        // Patient du rendez-vous terminé du cabinet de cardiologie, sans allergie
        if ($rdvTermine1->getPatient() !== $rdvConfirme1->getPatient()) {
            $dossierSimple = (new DossierMedical())
                ->setPatient($rdvTermine1->getPatient())
                ->setCabinet($rdvTermine1->getCabinet())
                ->setGroupeSanguin(GroupeSanguin::O_POSITIF)
                ->setAntecedentsMedicaux('Aucun antécédent notable.')
                ->setPoids(68.5)
                ->setTaille(170.0);
            $manager->persist($dossierSimple);
        }

        // Cabinet de dermatologie : allergie au latex
        $dossierDermato = (new DossierMedical())
            ->setPatient($rdvTermine2->getPatient())
            ->setCabinet($rdvTermine2->getCabinet())
            ->setGroupeSanguin(GroupeSanguin::B_NEGATIF)
            ->setAllergies([Allergie::LATEX])
            ->setNotes('Peau sensible, éviter les gants en latex.');
        $manager->persist($dossierDermato);

        // 4. Ordonnances (rendez-vous terminés) avec plusieurs lignes
        $ordonnanceCardio = (new Ordonnance())
            ->setRendezVous($rdvTermine1)
            ->setMedecin($rdvTermine1->getMedecin())
            ->setExamensPrescrits('Bilan lipidique et électrocardiogramme à 3 mois.')
            ->setRemarques('Contrôle de la tension une fois par semaine.')
            ->addLigne($this->ligne($medicaments['medicament-bisoprolol'], 1, 30, Repas::APRES))
            ->addLigne($this->ligne($medicaments['medicament-atorvastatine'], 1, 60, Repas::APRES))
            ->addLigne($this->ligne($medicaments['medicament-aspirine'], 1, 30, Repas::APRES));
        $manager->persist($ordonnanceCardio);
        $this->addReference('ordonnance-cardio-1', $ordonnanceCardio);

        $ordonnanceDermato = (new Ordonnance())
            ->setRendezVous($rdvTermine2)
            ->setMedecin($rdvTermine2->getMedecin())
            ->setRemarques('Application matin et soir sur peau propre.')
            ->addLigne($this->ligne($medicaments['medicament-creme'], 2, 14, Repas::AVANT));
        $manager->persist($ordonnanceDermato);

        $manager->flush();
    }

    private function ligne(Medicament $medicament, int $qteParJour, int $dureeJours, Repas $repas): LigneOrdonnance
    {
        return (new LigneOrdonnance())
            ->setMedicament($medicament)
            ->setQteParJour($qteParJour)
            ->setDureeJours($dureeJours)
            ->setRepas($repas);
    }
}