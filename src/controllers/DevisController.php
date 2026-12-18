<?php
declare(strict_types=1);

namespace Bungalows\controllers;

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\models\BungalowModel;
use Bungalows\models\ReservationModel;
use Bungalows\models\BungalowModel;
use Bungalows\models\DevisModel;

class DevisController
{
    public function calculer(): void
    {
        $demande = demande();
        $jour = jourDuFormulaire();
        $db = Base::ouvrir();

        $bungalow = (new BungalowModel($db))->getById($demande['id_bungalow']);
        if ($bungalow === null) {
            page([
                'saisie' => $demande,
                'jour' => $jour,
                'resultat' => ['erreurs' => ['Bungalow inconnu.']],
            ]);
            return;
        }

        if (
            Dates::lire($demande['arrivee']) === null
            || Dates::lire($demande['depart']) === null
            || $demande['depart'] <= $demande['arrivee']
        ) {
            page([
                'saisie' => $demande,
                'jour' => $jour,
                'resultat' => ['erreurs' => ['Renseignez un bungalow et des dates de séjour valides.']],
            ]);
            return;
        }

        $conflits = (new ReservationModel($db))->compterConflits($demande);
        $resultat = $conflits === 0
            ? ['lignes' => [['Disponibilité', 'Disponible']]]
            : ['erreurs' => ['Ce bungalow n’est pas disponible pour ces dates.']];

        page([
            'saisie' => $demande,
            'jour' => $jour,
            'resultat' => $resultat,
        ]);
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
