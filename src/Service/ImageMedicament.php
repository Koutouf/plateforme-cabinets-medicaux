<?php

namespace App\Service;

use App\Entity\Medicament;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class ImageMedicament
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads/medicaments')]
        private string $dossier,
    ) {
    }

    public function traiter(?UploadedFile $fichier, Medicament $medicament): void
    {
        if (null === $fichier) {
            return;
        }

        // nom aléatoire, extension déduite du contenu réel
        $nom = bin2hex(random_bytes(16)).'.'.$fichier->guessExtension();
        $fichier->move($this->dossier, $nom);

        $this->supprimer($medicament);
        $medicament->setImage($nom);
    }

    public function supprimer(Medicament $medicament): void
    {
        $image = $medicament->getImage();
        if ($image && is_file($this->dossier.'/'.basename($image))) {
            unlink($this->dossier.'/'.basename($image));
        }
    }
}