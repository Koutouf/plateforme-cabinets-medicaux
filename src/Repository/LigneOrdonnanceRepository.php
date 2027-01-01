<?php

namespace App\Repository;

use App\Entity\Cabinet;
use App\Entity\LigneOrdonnance;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LigneOrdonnance>
 */
class LigneOrdonnanceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LigneOrdonnance::class);
    }

//    /**
//     * @return LigneOrdonnance[] Returns an array of LigneOrdonnance objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('l')
//            ->andWhere('l.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('l.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?LigneOrdonnance
//    {
//        return $this->createQueryBuilder('l')
//            ->andWhere('l.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }

    /** @return int[] identifiants des médicaments du cabinet déjà prescrits dans une ordonnance */
    public function idsMedicamentsPrescrits(Cabinet $cabinet): array
    {
        $ids = $this->createQueryBuilder('l')
            ->select('IDENTITY(l.medicament)')
            ->distinct()
            ->join('l.medicament', 'm')
            ->andWhere('m.cabinet = :cabinet')
            ->setParameter('cabinet', $cabinet)
            ->getQuery()
            ->getSingleColumnResult();

        return array_map('intval', $ids);
    }
}
