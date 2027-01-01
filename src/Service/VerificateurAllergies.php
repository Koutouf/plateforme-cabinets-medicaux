<?php

namespace App\Service;

use App\Entity\DossierMedical;
use App\Entity\Ordonnance;

class VerificateurAllergies
{
    /** @return string[] médicaments contre-indiqués */
    public function conflits(Ordonnance $ordonnance, ?DossierMedical $dossier): array
    {
        $conflits = [];
        foreach ($ordonnance->getLignes() as $ligne) {
            $medicament = $ligne->getMedicament();
            if ($dossier && $medicament && !$medicament->estCompatible($dossier)) {
                $conflits[] = $medicament->getDesignation();
            }
        }

        return array_unique($conflits);
    }
}
