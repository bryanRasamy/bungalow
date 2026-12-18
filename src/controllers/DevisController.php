<?php
declare(strict_types=1);

namespace Bungalows\controllers;

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\models\ReservationModel;

class DevisController
{
    public function calculer(): void
    {
        $demande = demande();
        $jour = jourDuFormulaire();

        if (
            $demande['id_bungalow'] < 1
            || Dates::lire($demande['arrivee']) === null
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

        $conflits = (new ReservationModel(Base::ouvrir()))->compterConflits($demande);
        $resultat = $conflits === 0
            ? ['lignes' => [['Disponibilité', 'Disponible']]]
            : ['erreurs' => ['Ce bungalow n’est pas disponible pour ces dates.']];

        page([
            'saisie' => $demande,
            'jour' => $jour,
            'resultat' => $resultat,
        ]);
    }
}
