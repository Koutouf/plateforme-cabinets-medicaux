<?php

namespace App\Repository;

use App\Entity\Cabinet;
use App\Entity\Medecin;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Medecin>
 */
class MedecinRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Medecin::class);
    }

    /**
     * Recherche publique : médecins des cabinets donnés dont le nom ou le prénom contient chaque mot saisi.
     *
     * @param Cabinet[] $cabinets
     *
     * @return Medecin[]
     */
    public function rechercher(array $cabinets, string $nom = ''): array
    {
        if ([] === $cabinets) {
            return [];
        }

        $qb = $this->createQueryBuilder('m')
            ->addSelect('c', 's')
            ->join('m.cabinet', 'c')
            ->join('c.specialite', 's')
            ->where('m.cabinet IN (:cabinets)')
            ->setParameter('cabinets', $cabinets)
            ->orderBy('m.nom', 'ASC')
            ->addOrderBy('m.prenom', 'ASC');

        // « Dr Amine Gharbi » : on ignore le titre, puis chaque mot doit être dans le nom ou le prénom
        $nom = preg_replace('/^dr\.?\s+/iu', '', trim($nom)) ?? '';
        $mots = preg_split('/\s+/u', mb_substr($nom, 0, 100), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($mots as $i => $mot) {
            $qb->andWhere("m.nom LIKE :mot$i ESCAPE '!' OR m.prenom LIKE :mot$i ESCAPE '!'")
                ->setParameter("mot$i", '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $mot).'%');
        }

        return $qb->getQuery()->getResult();
    }
}
