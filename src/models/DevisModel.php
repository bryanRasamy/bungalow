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

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function validerDates(array $demande, string $jour): array
    {
        $erreurs = $this->datesInexistantes($demande + ['jour' => $jour]);
        if ($erreurs) {
            return $erreurs;
        }
        return $this->datesIncoherentes($demande, $jour);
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
}
