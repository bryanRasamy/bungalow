<?php
declare(strict_types=1);

namespace Bungalows\models;

use Bungalows\Dates;
use PDO;

class DevisModel
{
    private const DATES = [
        'arrivee' => "La date d'arrivée",
        'depart' => 'La date de départ',
        'jour' => 'La date du jour (simulation)',
    ];

    private const ENFANTS_PAR_PLACE = 2;
    private const NUITS_MAX = 30;
    private const ADULTES_MIN = 1;
    private const REMISES_DUREE = [14 => 15, 7 => 10];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function validerDemande(array $demande, array $bungalow, string $jour): array
    {
        $erreurs = $this->datesInexistantes($demande + ['jour' => $jour]);

        if ($erreurs) {
            return $erreurs;
        }

        return array_merge(
            $this->datesIncoherentes($demande, $jour),
            $this->validerDuree($demande),
            $this->validerAdultes($demande),
            $this->validerCapacite($demande, $bungalow)
        );
    }

    private function datesInexistantes(array $dates): array
    {
        $erreurs = [];

        foreach (self::DATES as $champ => $libelle) {
            if (Dates::lire($dates[$champ]) === null) {
                $erreurs[] = $libelle . " n'est pas une vraie date (format AAAA-MM-JJ).";
            }
        }

        return $erreurs;
    }

    private function datesIncoherentes(array $demande, string $jour): array
    {
        $erreurs = [];

        if ($demande['arrivee'] < $jour) {
            $erreurs[] = "L'arrivée (" . $demande['arrivee'] . ') est dans le passé : la date du jour est le ' . $jour . '.';
        }

        if ($demande['depart'] <= $demande['arrivee']) {
            $erreurs[] = "Le départ doit être strictement après l'arrivée.";
        }

        return $erreurs;
    }

    private function validerDuree(array $demande): array
    {
        $nuits = Dates::ecartJours($demande['arrivee'], $demande['depart']);
        if ($nuits > self::NUITS_MAX) {
            return ['Le séjour dépasse ' . self::NUITS_MAX . ' nuits (' . $nuits . ' demandées).'];
        }
        return [];
    }

    private function validerAdultes(array $demande): array
    {
        if ($demande['adultes'] < self::ADULTES_MIN) {
            return ['Il faut au moins un adulte.'];
        }
        return [];
    }

    private function places(array $demande): int
    {
        return $demande['adultes'] + intdiv($demande['enfants'] + self::ENFANTS_PAR_PLACE - 1, self::ENFANTS_PAR_PLACE);
    }

    private function validerCapacite(array $demande, array $bungalow): array
    {
        if ($demande['enfants'] < 0) {
            return ["Le nombre d'enfants ne peut pas être négatif."];
        }

        $places = $this->places($demande);

        if ($places > $bungalow['capacite']) {
            return ['Capacité dépassée : ' . $demande['adultes'] . ' adulte(s) et ' . $demande['enfants'] . ' enfant(s) occupent ' . $places . ' places, ' . $bungalow['nom'] . ' en a ' . $bungalow['capacite'] . '.'];
        }
        
        return [];
    }

    public function remiseDuree(int $nuits): int
    {
        foreach (self::REMISES_DUREE as $minimum => $pourcentage) {
            if ($nuits >= $minimum) {
                return $pourcentage;
            }
        }
        return 0;
    }
}
