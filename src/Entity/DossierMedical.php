<?php

namespace App\Entity;

use App\Enum\Allergie;
use App\Enum\GroupeSanguin;
use App\Repository\DossierMedicalRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DossierMedicalRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_dossier_patient_cabinet', columns: ['patient_id', 'cabinet_id'])]
#[UniqueEntity(fields: ['patient', 'cabinet'], message: 'Ce patient a déjà un dossier dans ce cabinet.')]
class DossierMedical
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(nullable: true, enumType: GroupeSanguin::class)]
    private ?GroupeSanguin $groupeSanguin = null;

    #[ORM\Column(type: Types::SIMPLE_ARRAY, nullable: true, enumType: Allergie::class)]
    private ?array $allergies = null;

    #[ORM\Column(type: 'encrypted_text', nullable: true)]
    #[Assert\Length(max: 5000)]
    private ?string $antecedentsMedicaux = null;

    #[ORM\Column(type: 'encrypted_text', nullable: true)]
    #[Assert\Length(max: 5000)]
    private ?string $traitementsEnCours = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Positive(message: "Le poids doit être positif.")]
    #[Assert\LessThan(500)]
    private ?float $poids = null;

    #[ORM\Column(nullable: true)]
    #[Assert\Positive(message: "La taille doit être positive.")]
    #[Assert\LessThan(260)]
    private ?float $taille = null;

    #[ORM\Column(type: 'encrypted_text', nullable: true)]
    #[Assert\Length(max: 5000)]
    private ?string $notes = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $patient = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Cabinet $cabinet = null;

    #[ORM\Column(type: 'encrypted_text', nullable: true)]
    #[Assert\Length(max: 5000)]
    private ?string $facteursRisque = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGroupeSanguin(): ?GroupeSanguin
    {
        return $this->groupeSanguin;
    }

    public function setGroupeSanguin(?GroupeSanguin $groupeSanguin): static
    {
        $this->groupeSanguin = $groupeSanguin;

        return $this;
    }

    /**
     * @return Allergie[]|null
     */
    public function getAllergies(): ?array
    {
        return $this->allergies;
    }

    public function setAllergies(?array $allergies): static
    {
        $this->allergies = $allergies;

        return $this;
    }

    public function getAntecedentsMedicaux(): ?string
    {
        return $this->antecedentsMedicaux;
    }

    public function setAntecedentsMedicaux(?string $antecedentsMedicaux): static
    {
        $this->antecedentsMedicaux = $antecedentsMedicaux;

        return $this;
    }

    public function getTraitementsEnCours(): ?string
    {
        return $this->traitementsEnCours;
    }

    public function setTraitementsEnCours(?string $traitementsEnCours): static
    {
        $this->traitementsEnCours = $traitementsEnCours;

        return $this;
    }

    public function getPoids(): ?float
    {
        return $this->poids;
    }

    public function setPoids(?float $poids): static
    {
        $this->poids = $poids;

        return $this;
    }

    public function getTaille(): ?float
    {
        return $this->taille;
    }

    public function setTaille(?float $taille): static
    {
        $this->taille = $taille;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }

    public function getPatient(): ?User
    {
        return $this->patient;
    }

    public function setPatient(?User $patient): static
    {
        $this->patient = $patient;

        return $this;
    }

    public function getCabinet(): ?Cabinet
    {
        return $this->cabinet;
    }

    public function setCabinet(?Cabinet $cabinet): static
    {
        $this->cabinet = $cabinet;

        return $this;
    }

    public function getFacteursRisque(): ?string
    {
        return $this->facteursRisque;
    }

    public function setFacteursRisque(?string $facteursRisque): static
    {
        $this->facteursRisque = $facteursRisque;

        return $this;
    }

    /** Indice de masse corporelle (poids en kg, taille en cm), ou null si une donnée manque. */
    public function calculerIMC(): ?float
    {
        if ($this->poids === null || $this->taille === null || $this->taille <= 0) {
            return null;
        }

        return round($this->poids / (($this->taille / 100) ** 2), 1);
    }

    public function estAllergique(Allergie $allergie): bool
    {
        return in_array($allergie, $this->allergies ?? [], true);
    }
}

