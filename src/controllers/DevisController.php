<?php
declare(strict_types=1);

namespace Bungalows\controllers;

use Bungalows\Base;
use Bungalows\models\BungalowModel;
use Bungalows\models\DevisModel;

class DevisController
{
    public function calculer(): void
    {
        $demande = demande();
        $db = Base::ouvrir();
        $bungalowModel = (new BungalowModel($db));

        $bungalow = $bungalowModel->getById($demande['id_bungalow']);

        if ($bungalow === null) {
            page(['saisie' => $demande, 'resultat' => ['erreurs' => ['Bungalow inconnu.']]]);
            return;
        }

        $devisModel = new DevisModel($db);
        $erreurs = $devisModel->validerDemande($demande, $bungalow, jourDuFormulaire());

        if ($erreurs) {
            page(['saisie' => $demande, 'resultat' => ['erreurs' => $erreurs]]);
            return;
        }
        
        page(['saisie' => $demande, 'message' => ['type' => 'ok', 'texte' => 'Demande acceptable.']]);
    }
}
