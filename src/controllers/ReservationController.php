<?php
declare(strict_types=1);

namespace Bungalows\controllers;

use Bungalows\Base;
use Bungalows\models\ReservationModel;

class ReservationController
{
    public function annuler(string $id): void
    {
        $jour = jourDuFormulaire();
        $db = Base::ouvrir();
        $reservationModel = new ReservationModel($db);
        $resultat = $reservationModel->annuler((int) $id, $jour);

        if (!empty($resultat['erreurs'])) {
            page(['resultat' => ['erreurs' => $resultat['erreurs']]]);
            return;
        }

        $calcul = $resultat['calcul'];
        page([
            'message' => [
                'type' => 'ok',
                'texte' => 'Réservation annulée : pénalité '
                    . $calcul['penalite'] . ' Ar, remboursement '
                    . $calcul['remboursement'] . ' Ar, reste dû '
                    . $calcul['resteDu'] . ' Ar.',
            ],
        ]);
    }
}
