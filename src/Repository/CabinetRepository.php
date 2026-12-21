<?php

namespace App\Repository;

use App\Entity\Cabinet;
use App\Enum\StatutAbonnement;
use App\Enum\StatutCabinet;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Cabinet> */
class CabinetRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Cabinet::class);
    }

    /**
     * Cabinets VALIDE avec un abonnement ACTIF et non expiré.
     *
     * @return Cabinet[]
     */
    public function findVisibles(int $specialite = 0, string $ville = '', ?string $slug = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->distinct()
            ->join('c.abonnements', 'a')
            ->where('c.statut = :statut')
            ->andWhere('a.statut = :actif')
            ->andWhere('a.dateFin >= :aujourdhui')
            ->setParameter('statut', StatutCabinet::VALIDE)
            ->setParameter('actif', StatutAbonnement::ACTIF)
            ->setParameter('aujourdhui', new \DateTimeImmutable('today'), Types::DATE_IMMUTABLE)
            ->orderBy('c.nom', 'ASC');

        if ($specialite > 0) {
            $qb->andWhere('c.specialite = :specialite')->setParameter('specialite', $specialite);
        }
        if ('' !== $ville) {
            $qb->andWhere('c.ville LIKE :ville')->setParameter('ville', '%'.addcslashes($ville, '%_\\').'%');
        }
        if (null !== $slug) {
            $qb->andWhere('c.slug = :slug')->setParameter('slug', $slug);
        }

        return $qb->getQuery()->getResult();
    }
}
