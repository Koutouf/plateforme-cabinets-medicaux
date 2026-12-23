<?php

namespace App\Entity;

use App\Enum\StatutRendezVous;
use App\Repository\RendezVousRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RendezVousRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_rdv_medecin_creneau', columns: ['medecin_id', 'creneau_actif'])]
#[ORM\Index(name: 'idx_rdv_medecin_debut', columns: ['medecin_id', 'date_heure_debut'])]
#[Assert\Expression('this.getDateHeureFin() > this.getDateHeureDebut()', message: 'La fin doit être postérieure au début.')]
class RendezVous
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, enumType: StatutRendezVous::class)]
    private StatutRendezVous $statut = StatutRendezVous::EN_ATTENTE;

    #[ORM\Column]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $dateHeureDebut = null;

    #[ORM\Column]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $dateHeureFin = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255)]
    private ?string $motif = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 2000)]
    private ?string $remarque = null;

    #[ORM\Column]
    private \DateTimeImmutable $dateCreation;

    /** Égal à dateHeureDebut tant que le RDV est actif, NULL une fois annulé (libère le créneau). */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $creneauActif = null;

    #[ORM\ManyToOne(inversedBy: 'rendezVous')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $patient = null;

    #[ORM\ManyToOne(inversedBy: 'rendezVous')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Medecin $medecin = null;

    /** Toujours le cabinet du médecin : fixé par setMedecin(), jamais à la main. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Cabinet $cabinet = null;

    public function __construct()
    {
        $this->dateCreation = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatut(): StatutRendezVous
    {
        return $this->statut;
    }

    public function getDateHeureDebut(): ?\DateTimeImmutable
    {
        return $this->dateHeureDebut;
    }

    public function setDateHeureDebut(\DateTimeImmutable $dateHeureDebut): static
    {
        $this->dateHeureDebut = $dateHeureDebut;
        if ($this->estActif()) {
            $this->creneauActif = $dateHeureDebut;
        }

        return $this;
    }

    public function getDateHeureFin(): ?\DateTimeImmutable
    {
        return $this->dateHeureFin;
    }

    public function setDateHeureFin(\DateTimeImmutable $dateHeureFin): static
    {
        $this->dateHeureFin = $dateHeureFin;

        return $this;
    }

    public function getMotif(): ?string
    {
        return $this->motif;
    }

    public function setMotif(?string $motif): static
    {
        $this->motif = $motif;

        return $this;
    }

    public function getRemarque(): ?string
    {
        return $this->remarque;
    }

    public function setRemarque(?string $remarque): static
    {
        $this->remarque = $remarque;

        return $this;
    }

    public function getDateCreation(): \DateTimeImmutable
    {
        return $this->dateCreation;
    }

    public function getCreneauActif(): ?\DateTimeImmutable
    {
        return $this->creneauActif;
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

    public function getMedecin(): ?Medecin
    {
        return $this->medecin;
    }

    public function setMedecin(?Medecin $medecin): static
    {
        $this->medecin = $medecin;
        // le cabinet du RDV est toujours celui du médecin (isolation multi-tenant)
        $this->cabinet = $medecin?->getCabinet();

        return $this;
    }

    public function getCabinet(): ?Cabinet
    {
        return $this->cabinet;
    }

    /** EN_ATTENTE ou CONFIRME : le créneau est occupé. */
    public function estActif(): bool
    {
        return in_array($this->statut, [StatutRendezVous::EN_ATTENTE, StatutRendezVous::CONFIRME], true);
    }

    public function confirmer(): void
    {
        if ($this->statut !== StatutRendezVous::EN_ATTENTE) {
            throw new \LogicException('Seul un rendez-vous en attente peut être confirmé.');
        }
        $this->statut = StatutRendezVous::CONFIRME;
    }

    public function annuler(): void
    {
        if (!$this->estActif()) {
            throw new \LogicException('Ce rendez-vous ne peut plus être annulé.');
        }
        $this->statut = StatutRendezVous::ANNULE;
        // libère le créneau : l'index unique ignore les valeurs NULL
        $this->creneauActif = null;
    }

    public function terminer(): void
    {
        if ($this->statut !== StatutRendezVous::CONFIRME) {
            throw new \LogicException('Seul un rendez-vous confirmé peut être terminé.');
        }
        $this->statut = StatutRendezVous::TERMINE;
    }

    /** Le patient peut annuler s'il reste plus de 24 h avant le rendez-vous. */
    public function estAnnulable(?\DateTimeImmutable $maintenant = null): bool
    {
        $maintenant ??= new \DateTimeImmutable();

        return $this->estActif() && $this->dateHeureDebut > $maintenant->modify('+24 hours');
    }
}