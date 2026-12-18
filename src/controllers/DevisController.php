<?php
declare(strict_types=1);

namespace Bungalows\controllers;

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\models\BungalowModel;
use Bungalows\models\DevisModel;
use Bungalows\models\ReservationModel;

class DevisController
{
    public function calculer(): void
    {
        $demande = demande();
        $jour = jourDuFormulaire();
        $db = Base::ouvrir();
        $bungalowModel = (new BungalowModel($db));

        $bungalow = $bungalowModel->getById($demande['id_bungalow']);

        if ($bungalow === null) {
            page(['saisie' => $demande, 'resultat' => ['erreurs' => ['Bungalow inconnu.']]]);
            return;
        }

        $devisModel = new DevisModel($db);
        $erreurs = $devisModel->validerDemande($demande, $bungalow, $jour);

        if ($erreurs) {
            page(['saisie' => $demande, 'resultat' => ['erreurs' => $erreurs]]);
            return;
        }

        $reservationModel = new ReservationModel($db);
        $erreurs = $devisModel->sejourMinimal(
            Dates::nuits($demande['arrivee'], $demande['depart'])
        );

        if ($reservationModel->compterConflits($demande) > 0) {
            $erreurs[] = "Ce bungalow n'est pas disponible pour ces dates.";
        }

        if ($erreurs) {
            page(['saisie' => $demande, 'resultat' => ['erreurs' => $erreurs]]);
            return;
        }

        $sejoursTermines = $reservationModel->compterSejoursTermines($demande['email'], $jour);
        $resultat = $devisModel->calculer($demande, $bungalow, $jour, $sejoursTermines);

        page(['saisie' => $demande, 'resultat' => $resultat]);
    }
}
