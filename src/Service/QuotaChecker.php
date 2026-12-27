<?php

namespace App\Service;

use App\Entity\Abonnement;
use App\Entity\Cabinet;
use App\Entity\Medecin;
use App\Entity\RendezVous;
use App\Enum\StatutAbonnement;
use App\Enum\StatutRendezVous;
use App\Exception\QuotaDepasseException;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Contrôle côté serveur des quotas du plan d'abonnement (médecins, rendez-vous par mois).
 * À appeler avant d'enregistrer, même si le formulaire est contourné.
 */
class QuotaChecker
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /** @throws QuotaDepasseException */
    public function verifierAjoutMedecin(Cabinet $cabinet): void
    {
        $plan = $this->abonnementActif($cabinet)->getPlanAbonnement();
        $nb = $this->compterMedecins($cabinet);

        if ($nb >= $plan->getNbMedecinsMax()) {
            throw new QuotaDepasseException(\sprintf(
                'Votre plan « %s » est limité à %d médecin(s). Passez à un plan supérieur pour en ajouter.',
                $plan->getNom(),
                $plan->getNbMedecinsMax(),
            ));
        }
    }

    /** @throws QuotaDepasseException */
    public function verifierNouveauRendezVous(Cabinet $cabinet, \DateTimeImmutable $dateRendezVous): void
    {
        $plan = $this->abonnementActif($cabinet)->getPlanAbonnement();
        $nb = $this->compterRendezVousDuMois($cabinet, $dateRendezVous);

        if ($nb >= $plan->getNbRdvParMois()) {
            throw new QuotaDepasseException(\sprintf(
                'Ce cabinet a atteint son quota de %d rendez-vous pour ce mois (plan « %s »).',
                $plan->getNbRdvParMois(),
                $plan->getNom(),
            ));
        }
    }

    /** @return array{plan: string, medecins: int, medecinsMax: int, rdvMois: int, rdvMax: int} */
    public function utilisation(Cabinet $cabinet): array
    {
        $plan = $this->abonnementActif($cabinet)->getPlanAbonnement();

        return [
            'plan' => $plan->getNom(),
            'medecins' => $this->compterMedecins($cabinet),
            'medecinsMax' => $plan->getNbMedecinsMax(),
            'rdvMois' => $this->compterRendezVousDuMois($cabinet, new \DateTimeImmutable()),
            'rdvMax' => $plan->getNbRdvParMois(),
        ];
    }

    private function abonnementActif(Cabinet $cabinet): Abonnement
    {
        $aujourdhui = new \DateTimeImmutable('today');

        $abonnement = $this->em->createQuery(
            'SELECT a FROM '.Abonnement::class.' a
             WHERE a.cabinet = :cabinet AND a.statut = :actif
               AND a.dateDebut <= :aujourdhui AND a.dateFin >= :aujourdhui
             ORDER BY a.dateFin DESC'
        )
            ->setParameter('cabinet', $cabinet)
            ->setParameter('actif', StatutAbonnement::ACTIF)
            ->setParameter('aujourdhui', $aujourdhui, Types::DATE_IMMUTABLE)
            ->setMaxResults(1)
            ->getOneOrNullResult();

        if (null === $abonnement) {
            throw new QuotaDepasseException('Ce cabinet n\'a aucun abonnement actif.');
        }

        return $abonnement;
    }

    private function compterMedecins(Cabinet $cabinet): int
    {
        return (int) $this->em->createQuery(
            'SELECT COUNT(m.id) FROM '.Medecin::class.' m WHERE m.cabinet = :cabinet'
        )->setParameter('cabinet', $cabinet)->getSingleScalarResult();
    }

    private function compterRendezVousDuMois(Cabinet $cabinet, \DateTimeImmutable $date): int
    {
        $debut = $date->modify('first day of this month')->setTime(0, 0);
        $fin = $debut->modify('+1 month');

        return (int) $this->em->createQuery(
            'SELECT COUNT(r.id) FROM '.RendezVous::class.' r
             WHERE r.cabinet = :cabinet AND r.statut != :annule
               AND r.dateHeureDebut >= :debut AND r.dateHeureDebut < :fin'
        )
            ->setParameter('cabinet', $cabinet)
            ->setParameter('annule', StatutRendezVous::ANNULE)
            ->setParameter('debut', $debut, Types::DATETIME_IMMUTABLE)
            ->setParameter('fin', $fin, Types::DATETIME_IMMUTABLE)
            ->getSingleScalarResult();
    }
}
