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
}
