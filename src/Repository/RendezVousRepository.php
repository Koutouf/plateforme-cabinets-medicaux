<?php

namespace App\Repository;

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
}
