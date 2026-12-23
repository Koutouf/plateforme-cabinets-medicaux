<?php

namespace App\Entity;

use App\Enum\Repas;
use App\Repository\LigneOrdonnanceRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: LigneOrdonnanceRepository::class)]
class LigneOrdonnance
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Positive(message: "La quantité par jour doit être positive.")]
    #[Assert\LessThanOrEqual(20)]
    private ?int $qteParJour = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Positive(message: "La durée doit être positive.")]
    #[Assert\LessThanOrEqual(365)]
    private ?int $dureeJours = null;

    #[ORM\Column(enumType: Repas::class)]
    #[Assert\NotNull(message: "Indiquez avant ou après le repas.")]
    private ?Repas $repas = null;

    #[ORM\ManyToOne(inversedBy: 'lignes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Ordonnance $ordonnance = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: "Le médicament est obligatoire.")]
    private ?Medicament $medicament = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getQteParJour(): ?int
    {
        return $this->qteParJour;
    }

    public function setQteParJour(?int $qteParJour): static
    {
        $this->qteParJour = $qteParJour;

        return $this;
    }

    public function getDureeJours(): ?int
    {
        return $this->dureeJours;
    }

    public function setDureeJours(?int $dureeJours): static
    {
        $this->dureeJours = $dureeJours;

        return $this;
    }

    public function getRepas(): ?Repas
    {
        return $this->repas;
    }

    public function setRepas(?Repas $repas): static
    {
        $this->repas = $repas;

        return $this;
    }

    public function getOrdonnance(): ?Ordonnance
    {
        return $this->ordonnance;
    }

    public function setOrdonnance(?Ordonnance $ordonnance): static
    {
        $this->ordonnance = $ordonnance;

        return $this;
    }

    public function getMedicament(): ?Medicament
    {
        return $this->medicament;
    }

    public function setMedicament(?Medicament $medicament): static
    {
        $this->medicament = $medicament;

        return $this;
    }

    public function quantiteTotale(): int
    {
        return ($this->qteParJour ?? 0) * ($this->dureeJours ?? 0);
    }

    #[Assert\IsTrue(message: "Le médicament doit appartenir au même cabinet que l'ordonnance.")]
    public function isMedicamentDuCabinet(): bool
    {
        if ($this->medicament === null || $this->ordonnance === null) {
            return true;
        }

        return $this->medicament->getCabinet() === $this->ordonnance->getCabinet();
    }
}
