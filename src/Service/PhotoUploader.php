<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Enregistre les photos des médecins de façon sûre :
 * - le type (MIME) et la taille sont déjà vérifiés par le formulaire (contrainte Image) ;
 * - le nom d'origine est IGNORÉ : nom aléatoire + extension déduite du contenu réel
 *   (un "photo.php" ne peut donc jamais être enregistré avec l'extension .php).
 */
class PhotoUploader
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads/medecins')]
        private string $dossier,
    ) {
    }

    public function enregistrer(UploadedFile $fichier): string
    {
        $extension = $fichier->guessExtension(); // basé sur le contenu, pas sur le nom
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw new \InvalidArgumentException('Type de fichier non autorisé.');
        }

        $nom = bin2hex(random_bytes(16)).'.'.$extension;
        $fichier->move($this->dossier, $nom);

        return $nom;
    }

    public function supprimer(?string $nom): void
    {
        if (!$nom) {
            return;
        }

        // basename() empêche de sortir du dossier (ex. "../../.env")
        $chemin = $this->dossier.'/'.basename($nom);
        if (is_file($chemin)) {
            unlink($chemin);
        }
    }
}
