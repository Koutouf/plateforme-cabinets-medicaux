<?php

namespace App\Entity;

use App\Repository\PlanAbonnementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PlanAbonnementRepository::class)]
#[UniqueEntity('nom')]
class PlanAbonnement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 50)]
    private ?string $nom = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotBlank]
    #[Assert\PositiveOrZero]
    private ?string $prixMensuel = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Positive]
    private ?int $nbMedecinsMax = null;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\Positive]
    private ?int $nbRdvParMois = null;

    #[ORM\Column(type: Types::JSON)]
    private array $fonctionnalites = [];

    #[ORM\Column]
    private bool $actif = true;

    /** @var Collection<int, Abonnement> */
    #[ORM\OneToMany(targetEntity: Abonnement::class, mappedBy: 'planAbonnement')]
    private Collection $abonnements;

    public function __construct()
    {
        $this->abonnements = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getPrixMensuel(): ?string
    {
        return $this->prixMensuel;
    }

    public function setPrixMensuel(?string $prixMensuel): static
    {
        $this->prixMensuel = $prixMensuel;

        return $this;
    }

    public function getNbMedecinsMax(): ?int
    {
        return $this->nbMedecinsMax;
    }

    public function setNbMedecinsMax(?int $nbMedecinsMax): static
    {
        $this->nbMedecinsMax = $nbMedecinsMax;

        return $this;
    }

    public function getNbRdvParMois(): ?int
    {
        return $this->nbRdvParMois;
    }

    public function setNbRdvParMois(?int $nbRdvParMois): static
    {
        $this->nbRdvParMois = $nbRdvParMois;

        return $this;
    }

    public function getFonctionnalites(): array
    {
        return $this->fonctionnalites;
    }

    public function setFonctionnalites(array $fonctionnalites): static
    {
        $this->fonctionnalites = $fonctionnalites;

        return $this;
    }

    public function isActif(): bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    /** @return Collection<int, Abonnement> */
    public function getAbonnements(): Collection
    {
        return $this->abonnements;
    }

    public function addAbonnement(Abonnement $abonnement): static
    {
        if (!$this->abonnements->contains($abonnement)) {
            $this->abonnements->add($abonnement);
            $abonnement->setPlanAbonnement($this);
        }

        return $this;
    }
}
