<?php
declare(strict_types=1);

namespace Bungalows\controllers;

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\models\BungalowModel;
use Bungalows\models\DevisModel;
use Bungalows\models\ReservationModel;

class ReservationController
{
    public function reserver(): void
    {
        $demande = demande();
        $jour = jourDuFormulaire();
        $db = Base::ouvrir();
        $bungalowModel = new BungalowModel($db);

        $bungalow = $bungalowModel->getById($demande['id_bungalow']);

        if ($bungalow === null) {
            page(['saisie' => $demande, 'resultat' => ['erreurs' => ['Bungalow inconnu.']]]);
            return;
        }

        $devisModel = new DevisModel($db);
        $reservationModel = new ReservationModel($db);
        $erreurs = $devisModel->validerDemande($demande, $bungalow, $jour);

        if (!$erreurs) {
            $erreurs = array_merge(
                $devisModel->sejourMinimal(Dates::nuits($demande['arrivee'], $demande['depart'])),
                $reservationModel->validerClient($demande)
            );
        }

        if ($erreurs) {
            page(['saisie' => $demande, 'resultat' => ['erreurs' => $erreurs]]);
            return;
        }

        $sejoursTermines = $reservationModel->compterSejoursTermines($demande['email'], $jour);
        $montants = $devisModel->calculer($demande, $bungalow, $jour, $sejoursTermines)['montants'];
        $id = $reservationModel->reserver($demande, $montants, $jour);

        if ($id === null) {
            page(['saisie' => $demande, 'resultat' => ['erreurs' => ["Ce bungalow n'est pas disponible pour ces dates."]]]);
            return;
        }

        $acompte = number_format($montants['acompte'], 0, ',', ' ');
        page(['message' => ['type' => 'ok', 'texte' => 'Réservation n° ' . $id . ' enregistrée : acompte de ' . $acompte . ' Ar versé.']]);
    }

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
