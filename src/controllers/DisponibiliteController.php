<?php
declare(strict_types=1);

namespace Bungalows\controllers;

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\models\BungalowModel;
use Bungalows\models\ReservationModel;
use Flight;

class DisponibiliteController
{
    public function chercher(): void
    {
        $donnees = Flight::request()->data;
        $recherche = [
            'id_bungalow' => (int) $donnees->id_bungalow,
            'nuits' => (int) $donnees->nuits,
            'debut' => (string) $donnees->debut,
        ];
        $db = Base::ouvrir();
        $bungalowModel = new BungalowModel($db);

        $bungalow = $bungalowModel->getById($recherche['id_bungalow']);

        if ($bungalow === null) {
            page(['recherche' => $recherche, 'message' => ['type' => 'erreur', 'texte' => 'Bungalow inconnu.']]);
            return;
        }

        $reservationModel = new ReservationModel($db);
        $erreurs = $reservationModel->validerRecherche($recherche, jourDuFormulaire());

        if ($erreurs) {
            page(['recherche' => $recherche, 'message' => ['type' => 'erreur', 'texte' => implode(' ', $erreurs)]]);
            return;
        }

        $arrivee = $reservationModel->prochaineArriveeLibre($recherche);
        $titre = $bungalow['nom'] . ', ' . $recherche['nuits'] . ' nuit(s) : ';

        if ($arrivee === null) {
            $texte = $titre . "aucune arrivée libre d'ici le " . $reservationModel->limiteRecherche($recherche) . '.';
            page(['recherche' => $recherche, 'message' => ['type' => 'erreur', 'texte' => $texte]]);
            return;
        }

        $texte = $titre . 'première arrivée libre le ' . $arrivee . ' (départ le ' . Dates::ajouter($arrivee, $recherche['nuits']) . ').';
        page(['recherche' => $recherche, 'message' => ['type' => 'ok', 'texte' => $texte]]);
    }
}
