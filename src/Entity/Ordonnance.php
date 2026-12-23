<?php

namespace App\Entity;

use App\Enum\StatutRendezVous;
use App\Repository\OrdonnanceRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OrdonnanceRepository::class)]
class Ordonnance
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $dateEmission = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 2000)]
    private ?string $examensPrescrits = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 2000)]
    private ?string $remarques = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $fichierPdf = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: "Le rendez-vous est obligatoire.")]
    private ?RendezVous $rendezVous = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: "Le médecin est obligatoire.")]
    private ?Medecin $medecin = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Cabinet $cabinet = null;

    /**
     * @var Collection<int, LigneOrdonnance>
     */
    #[ORM\OneToMany(targetEntity: LigneOrdonnance::class, mappedBy: 'ordonnance', cascade: ['persist'], orphanRemoval: true)]
    #[Assert\Count(min: 1, minMessage: "Une ordonnance doit contenir au moins une ligne.")]
    #[Assert\Valid]
    private Collection $lignes;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDateEmission(): ?\DateTimeImmutable
    {
        return $this->dateEmission;
    }

    public function setDateEmission(\DateTimeImmutable $dateEmission): static
    {
        $this->dateEmission = $dateEmission;

        return $this;
    }

    public function getExamensPrescrits(): ?string
    {
        return $this->examensPrescrits;
    }

    public function setExamensPrescrits(?string $examensPrescrits): static
    {
        $this->examensPrescrits = $examensPrescrits;

        return $this;
    }

    public function getRemarques(): ?string
    {
        return $this->remarques;
    }

    public function setRemarques(?string $remarques): static
    {
        $this->remarques = $remarques;

        return $this;
    }

    public function getFichierPdf(): ?string
    {
        return $this->fichierPdf;
    }

    public function setFichierPdf(?string $fichierPdf): static
    {
        $this->fichierPdf = $fichierPdf;

        return $this;
    }

    public function getRendezVous(): ?RendezVous
    {
        return $this->rendezVous;
    }

    public function setRendezVous(?RendezVous $rendezVous): static
    {
        $this->rendezVous = $rendezVous;
        // le cabinet est toujours celui du rendez-vous (isolation multi-tenant)
        $this->cabinet = $rendezVous?->getCabinet();

        return $this;
    }

    public function getMedecin(): ?Medecin
    {
        return $this->medecin;
    }

    public function setMedecin(?Medecin $medecin): static
    {
        $this->medecin = $medecin;

        return $this;
    }

    public function getCabinet(): ?Cabinet
    {
        return $this->cabinet;
    }

    public function __construct()
    {
        $this->dateEmission = new \DateTimeImmutable();
        $this->lignes = new ArrayCollection();
    }

    #[Assert\IsTrue(message: "L'ordonnance exige un rendez-vous confirmé ou terminé.")]
    public function isRendezVousEligible(): bool
    {
        if ($this->rendezVous === null) {
            return true;
        }

        return in_array($this->rendezVous->getStatut(), [StatutRendezVous::CONFIRME, StatutRendezVous::TERMINE], true);
    }

    #[Assert\IsTrue(message: "Le médecin doit appartenir au cabinet de l'ordonnance.")]
    public function isMedecinDuCabinet(): bool
    {
        if ($this->medecin === null || $this->cabinet === null) {
            return true;
        }

        return $this->medecin->getCabinet() === $this->cabinet;
    }

    /**
     * @return Collection<int, LigneOrdonnance>
     */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(LigneOrdonnance $ligne): static
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setOrdonnance($this);
        }

        return $this;
    }

    public function removeLigne(LigneOrdonnance $ligne): static
    {
        if ($this->lignes->removeElement($ligne)) {
            // set the owning side to null (unless already changed)
            if ($ligne->getOrdonnance() === $this) {
                $ligne->setOrdonnance(null);
            }
        }

        return $this;
    }

    public function ajouterLigne(LigneOrdonnance $ligne): void
    {
        $this->addLigne($ligne);
    }
}
