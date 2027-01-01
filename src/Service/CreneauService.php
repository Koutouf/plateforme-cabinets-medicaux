<?php

namespace App\Service;

use App\Entity\Indisponibilite;
use App\Entity\Medecin;
use App\Entity\RendezVous;
use App\Repository\RendezVousRepository;

/**
 * Calcule les créneaux libres d'un médecin pour un jour donné.
 *
 * Règles :
 *  - horaires d'ouverture : 09:00 -> 17:00, créneaux de 30 minutes (dernier créneau : 16:30) ;
 *  - un créneau déjà passé n'est pas proposé ;
 *  - un créneau qui chevauche une indisponibilité n'est pas proposé ;
 *  - un créneau qui chevauche un rendez-vous actif (en attente ou confirmé) n'est pas proposé ;
 *    un rendez-vous annulé libère son créneau.
 */
class CreneauService
{
    public const HEURE_OUVERTURE = 9;
    public const HEURE_FERMETURE = 17;
    public const DUREE_MINUTES = 30;
    public const JOURS_MAX = 90; // on peut réserver jusqu'à 3 mois à l'avance

    public function __construct(private RendezVousRepository $rendezVousRepository)
    {
    }

    /**
     * @return list<\DateTimeImmutable> heures de début des créneaux libres
     */
    public function creneauxDisponibles(Medecin $medecin, \DateTimeImmutable $jour, ?\DateTimeImmutable $maintenant = null): array
    {
        $debutJournee = $jour->setTime(self::HEURE_OUVERTURE, 0);
        $finJournee = $jour->setTime(self::HEURE_FERMETURE, 0);

        return $this->calculer(
            $jour,
            $medecin->getIndisponibilites(),
            $this->rendezVousRepository->findActifsDuMedecinEntre($medecin, $debutJournee, $finJournee),
            $maintenant ?? new \DateTimeImmutable(),
        );
    }

    /**
     * Vérification côté serveur au moment de réserver :
     * le début demandé doit être EXACTEMENT un des créneaux libres (pas 10:07, pas 18:00, pas une date passée...).
     */
    public function estCreneauDisponible(Medecin $medecin, \DateTimeImmutable $debut, ?\DateTimeImmutable $maintenant = null): bool
    {
        foreach ($this->creneauxDisponibles($medecin, $debut, $maintenant) as $creneau) {
            if ($creneau == $debut) {
                return true;
            }
        }

        return false;
    }

    /** Jour réservable = format AAAA-MM-JJ, entre aujourd'hui et +90 jours (sinon null). */
    public function lireJour(string $valeur): ?\DateTimeImmutable
    {
        $jour = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);
        if (false === $jour || $jour->format('Y-m-d') !== $valeur) {
            return null;
        }
        $aujourdhui = new \DateTimeImmutable('today');
        if ($jour < $aujourdhui || $jour > $aujourdhui->modify('+'.self::JOURS_MAX.' days')) {
            return null;
        }

        return $jour;
    }

    public function finDuCreneau(\DateTimeImmutable $debut): \DateTimeImmutable
    {
        return $debut->modify('+'.self::DUREE_MINUTES.' minutes');
    }

    /**
     * Calcul "pur" (sans base de données) : c'est cette méthode que testent les tests unitaires.
     *
     * @param iterable<Indisponibilite> $indisponibilites
     * @param iterable<RendezVous>      $rendezVous
     *
     * @return list<\DateTimeImmutable>
     */
    public function calculer(\DateTimeImmutable $jour, iterable $indisponibilites, iterable $rendezVous, \DateTimeImmutable $maintenant): array
    {
        $creneaux = [];
        $debut = $jour->setTime(self::HEURE_OUVERTURE, 0);
        $fermeture = $jour->setTime(self::HEURE_FERMETURE, 0);

        while ($this->finDuCreneau($debut) <= $fermeture) {
            $fin = $this->finDuCreneau($debut);

            if ($debut > $maintenant
                && !$this->chevaucheIndisponibilite($debut, $fin, $indisponibilites)
                && !$this->chevaucheRendezVous($debut, $fin, $rendezVous)
            ) {
                $creneaux[] = $debut;
            }

            $debut = $fin;
        }

        return $creneaux;
    }

    /** @param iterable<Indisponibilite> $indisponibilites */
    private function chevaucheIndisponibilite(\DateTimeImmutable $debut, \DateTimeImmutable $fin, iterable $indisponibilites): bool
    {
        foreach ($indisponibilites as $indisponibilite) {
            if ($indisponibilite->chevauche($debut, $fin)) {
                return true;
            }
        }

        return false;
    }

    /** @param iterable<RendezVous> $rendezVous */
    private function chevaucheRendezVous(\DateTimeImmutable $debut, \DateTimeImmutable $fin, iterable $rendezVous): bool
    {
        foreach ($rendezVous as $rdv) {
            if ($rdv->estActif() && $debut < $rdv->getDateHeureFin() && $fin > $rdv->getDateHeureDebut()) {
                return true;
            }
        }

        return false;
    }
}
