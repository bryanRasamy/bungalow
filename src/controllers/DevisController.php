<?php
declare(strict_types=1);

namespace Bungalows\controllers;

use Bungalows\Base;
use Bungalows\models\DevisModel;

class DevisController
{
    public function calculer(): void
    {
        $demande = demande();
        $devisModel = (new DevisModel(Base::ouvrir()));
        $erreurs = $devisModel->validerDates($demande, jourDuFormulaire());

        if ($erreurs) {
            page(['saisie' => $demande, 'resultat' => ['erreurs' => $erreurs]]);
            return;
        }
        page(['saisie' => $demande, 'message' => ['type' => 'ok', 'texte' => 'Demande acceptable.']]);
    }
}
