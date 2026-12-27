<?php

namespace App\Service;

use App\Entity\Ordonnance;
use Dompdf\Dompdf;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Environment;

class PdfOrdonnanceGenerator
{
    public function __construct(
        private Environment $twig,
        #[Autowire('%kernel.project_dir%/var/ordonnances')]
        private string $dossier,
    ) {
    }

    /** Crée le PDF hors du dossier public et retourne son chemin. */
    public function generer(Ordonnance $ordonnance): string
    {
        if (!is_dir($this->dossier)) {
            mkdir($this->dossier, 0700, true);
        }

        $pdf = new Dompdf();
        $pdf->loadHtml($this->twig->render('ordonnance/pdf.html.twig', ['ordonnance' => $ordonnance]));
        $pdf->render();

        $chemin = $this->dossier.'/ordonnance-'.$ordonnance->getId().'.pdf';
        file_put_contents($chemin, $pdf->output());

        return $chemin;
    }
}