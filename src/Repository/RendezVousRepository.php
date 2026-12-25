<?php

namespace App\Repository;

use App\Entity\Cabinet;
use App\Entity\Medecin;
use App\Entity\RendezVous;
use App\Enum\StatutRendezVous;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RendezVous>
 */
class RendezVousRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RendezVous::class);
    }

    /**
     * Rendez-vous actifs (en attente ou confirmés) d'un médecin qui chevauchent la période [debut, fin[.
     *
     * @return RendezVous[]
     */
    public function findActifsDuMedecinEntre(Medecin $medecin, \DateTimeImmutable $debut, \DateTimeImmutable $fin): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.medecin = :medecin')
            ->andWhere('r.statut IN (:actifs)')
            ->andWhere('r.dateHeureDebut < :fin')
            ->andWhere('r.dateHeureFin > :debut')
            ->setParameter('medecin', $medecin)
            ->setParameter('actifs', [StatutRendezVous::EN_ATTENTE, StatutRendezVous::CONFIRME])
            ->setParameter('debut', $debut)
            ->setParameter('fin', $fin)
            ->orderBy('r.dateHeureDebut', 'ASC')
            ->getQuery()
            ->getResult()
        ;
    }

    /**
     * Nombre de rendez-vous non annulés d'un cabinet sur le mois de $date (pour le quota du plan).
     */
    public function countDuCabinetPourMois(Cabinet $cabinet, \DateTimeImmutable $date): int
    {
        $debutMois = $date->modify('first day of this month')->setTime(0, 0);
        $debutMoisSuivant = $debutMois->modify('+1 month');

        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.cabinet = :cabinet')
            ->andWhere('r.statut != :annule')
            ->andWhere('r.dateHeureDebut >= :debut')
            ->andWhere('r.dateHeureDebut < :fin')
            ->setParameter('cabinet', $cabinet)
            ->setParameter('annule', StatutRendezVous::ANNULE)
            ->setParameter('debut', $debutMois)
            ->setParameter('fin', $debutMoisSuivant)
            ->getQuery()
            ->getSingleScalarResult()
        ;
    }

    /**
     * Liste filtrée des rendez-vous d'UN cabinet (back-office du gérant).
     *
     * @return RendezVous[]
     */
    public function rechercherPourCabinet(
        Cabinet $cabinet,
        ?StatutRendezVous $statut = null,
        ?Medecin $medecin = null,
        ?\DateTimeImmutable $du = null,
        ?\DateTimeImmutable $au = null,
    ): array {
        $qb = $this->createQueryBuilder('r')
            ->addSelect('m', 'p')
            ->join('r.medecin', 'm')
            ->join('r.patient', 'p')
            ->andWhere('r.cabinet = :cabinet')
            ->setParameter('cabinet', $cabinet)
            ->orderBy('r.dateHeureDebut', 'DESC')
            ->setMaxResults(200);

        if (null !== $statut) {
            $qb->andWhere('r.statut = :statut')->setParameter('statut', $statut);
        }
        if (null !== $medecin) {
            $qb->andWhere('r.medecin = :medecin')->setParameter('medecin', $medecin);
        }
        if (null !== $du) {
            $qb->andWhere('r.dateHeureDebut >= :du')->setParameter('du', $du->setTime(0, 0));
        }
        if (null !== $au) {
            $qb->andWhere('r.dateHeureDebut < :au')->setParameter('au', $au->setTime(0, 0)->modify('+1 day'));
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Statistiques : nombre de RDV par statut pour un cabinet.
     *
     * @return array<string, int> ex. ['EN_ATTENTE' => 3, 'CONFIRME' => 5, ...]
     */
    public function compterParStatut(Cabinet $cabinet): array
    {
        $lignes = $this->createQueryBuilder('r')
            ->select('r.statut AS statut, COUNT(r.id) AS nb')
            ->andWhere('r.cabinet = :cabinet')
            ->setParameter('cabinet', $cabinet)
            ->groupBy('r.statut')
            ->getQuery()
            ->getArrayResult();

        $resultat = [];
        foreach (StatutRendezVous::cases() as $cas) {
            $resultat[$cas->value] = 0;
        }
        foreach ($lignes as $ligne) {
            $cle = $ligne['statut'] instanceof StatutRendezVous ? $ligne['statut']->value : (string) $ligne['statut'];
            $resultat[$cle] = (int) $ligne['nb'];
        }

        return $resultat;
    }

    /**
     * Statistiques : nombre de RDV (non annulés) par médecin.
     *
     * @return list<array{medecin: string, nb: int}>
     */
    public function compterParMedecin(Cabinet $cabinet): array
    {
        $lignes = $this->createQueryBuilder('r')
            ->select('m.prenom, m.nom, COUNT(r.id) AS nb')
            ->join('r.medecin', 'm')
            ->andWhere('r.cabinet = :cabinet')
            ->andWhere('r.statut != :annule')
            ->setParameter('cabinet', $cabinet)
            ->setParameter('annule', StatutRendezVous::ANNULE)
            ->groupBy('m.id, m.prenom, m.nom')
            ->orderBy('nb', 'DESC')
            ->getQuery()
            ->getArrayResult();

        return array_map(fn (array $l) => ['medecin' => 'Dr '.$l['prenom'].' '.$l['nom'], 'nb' => (int) $l['nb']], $lignes);
    }

    /**
     * Statistiques : nombre de RDV (non annulés) par mois sur les $nbMois derniers mois (mois en cours inclus).
     *
     * @return array<string, int> ex. ['2026-07' => 4, ..., '2026-12' => 9]
     */
    public function compterParMois(Cabinet $cabinet, int $nbMois = 6): array
    {
        $debut = (new \DateTimeImmutable('first day of this month'))->setTime(0, 0)->modify('-'.($nbMois - 1).' months');
        $fin = $debut->modify('+'.$nbMois.' months');

        $resultat = [];
        for ($mois = $debut; $mois < $fin; $mois = $mois->modify('+1 month')) {
            $resultat[$mois->format('Y-m')] = 0;
        }

        // regroupement en PHP (DQL n'a pas de fonction "mois" portable entre MySQL et les autres bases)
        $dates = $this->createQueryBuilder('r')
            ->select('r.dateHeureDebut')
            ->andWhere('r.cabinet = :cabinet')
            ->andWhere('r.statut != :annule')
            ->andWhere('r.dateHeureDebut >= :debut')
            ->andWhere('r.dateHeureDebut < :fin')
            ->setParameter('cabinet', $cabinet)
            ->setParameter('annule', StatutRendezVous::ANNULE)
            ->setParameter('debut', $debut)
            ->setParameter('fin', $fin)
            ->getQuery()
            ->getArrayResult();

        foreach ($dates as $ligne) {
            ++$resultat[$ligne['dateHeureDebut']->format('Y-m')];
        }

        return $resultat;
    }
}
