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
    private const SAISON_HAUTE = 150;
    private const SAISON_MOYENNE = 120;
    private const SAISON_BASSE = 100;
    private const COEFFICIENT_SEMAINE = 100;
    private const COEFFICIENT_WEEK_END = 120;
    private const DIVISEUR_PRIX_NUIT = 10000;
    private const MOITIE_DIVISEUR_PRIX_NUIT = 5000;
    private const REMISES_DUREE = [14 => 15, 7 => 10];
    private const REMISES_FIDELITE = [5 => 8, 2 => 5];
    private const CENT = 100;
    private const TAXE_PAR_ADULTE = 2000;
    private const NUITS_TAXEES_MAX = 7;
    private const ACOMPTE_POURCENTAGE = 30;
    private const ARRONDI_ACOMPTE = 1000;
    private const DELAI_ACOMPTE_JOURS = 7;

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

    public function saison(string $nuit): int
    {
        $jour = Dates::lire($nuit)->format('m-d');

        if (
            ($jour >= '07-15' && $jour <= '09-15')
            || $jour >= '12-15'
            || $jour <= '01-05'
        ) {
            return self::SAISON_HAUTE;
        }

        if (
            ($jour >= '05-01' && $jour <= '07-14')
            || ($jour >= '09-16' && $jour <= '11-30')
        ) {
            return self::SAISON_MOYENNE;
        }

        return self::SAISON_BASSE;
    }

    public function prixNuit(array $bungalow, string $nuit): int
    {
        $jourSemaine = (int) Dates::lire($nuit)->format('N');
        $coefficientWeekEnd = self::COEFFICIENT_SEMAINE;

        if ($jourSemaine === 5 || $jourSemaine === 6) {
            $coefficientWeekEnd = self::COEFFICIENT_WEEK_END;
        }

        $prix = $bungalow['prix_base'] * $this->saison($nuit) * $coefficientWeekEnd;

        return intdiv(
            $prix + self::MOITIE_DIVISEUR_PRIX_NUIT,
            self::DIVISEUR_PRIX_NUIT
        );
    }

    public function sejourMinimal(array $nuits): array
    {
        $minimum = 1;

        foreach ($nuits as $nuit) {
            $jour = Dates::lire($nuit)->format('m-d');

            if ($jour >= '12-24' || $jour <= '01-01') {
                $minimum = 5;
                break;
            }

            if ($this->saison($nuit) === self::SAISON_HAUTE) {
                $minimum = 3;
            }
        }

        if (count($nuits) < $minimum) {
            return ['Le séjour doit comporter au moins ' . $minimum . ' nuits.'];
        }

        return [];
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

    public function contientHauteSaison(array $nuits): bool
    {
        foreach ($nuits as $nuit) {
            if ($this->saison($nuit) === self::SAISON_HAUTE) {
                return true;
            }
        }
        return false;
    }

    public function remiseFidelite(int $sejoursTermines, array $nuits): int
    {
        if ($this->contientHauteSaison($nuits)) {
            return 0;
        }
        foreach (self::REMISES_FIDELITE as $minimum => $pourcentage) {
            if ($sejoursTermines >= $minimum) {
                return $pourcentage;
            }
        }
        return 0;
    }

    public function choisirRemise(int $sousTotal, array $nuits, int $sejoursTermines): array
    {
        $remise = $this->retenirRemise(
            $this->remiseDuree(count($nuits)),
            $this->remiseFidelite($sejoursTermines, $nuits)
        );

        $remise['montant'] = $this->appliquerPourcentage($sousTotal, $remise['pourcentage']);

        return $remise;
    }

    public function retenirRemise(int $duree, int $fidelite): array
    {
        if ($duree === 0 && $fidelite === 0) {
            return ['type' => 'aucune', 'pourcentage' => 0];
        }

        if ($duree >= $fidelite) {
            return ['type' => 'longue durée', 'pourcentage' => $duree];
        }
        
        return ['type' => 'fidélité', 'pourcentage' => $fidelite];
    }

    private function appliquerPourcentage(int $montant, int $pourcentage): int
    {
        return intdiv($montant * $pourcentage + intdiv(self::CENT, 2), self::CENT);
    }

    public function taxe(array $demande, array $nuits): int
    {
        $nuitsTaxees = min(count($nuits), self::NUITS_TAXEES_MAX);

        return self::TAXE_PAR_ADULTE * $demande['adultes'] * $nuitsTaxees;
    }

    public function acompte(int $net, array $demande, string $jour): int
    {
        if (Dates::ecartJours($jour, $demande['arrivee']) < self::DELAI_ACOMPTE_JOURS) {
            return $net;
        }
        $diviseur = self::CENT * self::ARRONDI_ACOMPTE;
        $milliers = intdiv($net * self::ACOMPTE_POURCENTAGE + $diviseur - 1, $diviseur);

        return min($milliers * self::ARRONDI_ACOMPTE, $net);
    }

    public function calculer(array $demande, array $bungalow, string $jour, int $sejoursTermines): array
    {
        $nuits = Dates::nuits($demande['arrivee'], $demande['depart']);
        $detail = $this->detailNuits($bungalow, $nuits);
        $devis = ['nuits' => count($nuits), 'sousTotal' => array_sum(array_column($detail, 1))];
        $devis['remise'] = $this->choisirRemise($devis['sousTotal'], $nuits, $sejoursTermines);
        $devis['net'] = $devis['sousTotal'] - $devis['remise']['montant'];
        $devis['taxe'] = $this->taxe($demande, $nuits);
        $devis['acompte'] = $this->acompte($devis['net'], $demande, $jour);

        return [
            'lignes' => $this->lignesDevis($bungalow, $devis),
            'detail' => $detail,
            'reservable' => true,
            'montants' => ['net' => $devis['net'], 'taxe' => $devis['taxe'], 'acompte' => $devis['acompte']],
        ];
    }

    private function detailNuits(array $bungalow, array $nuits): array
    {
        $detail = [];
        foreach ($nuits as $nuit) {
            $detail[] = [$nuit, $this->prixNuit($bungalow, $nuit)];
        }
        return $detail;
    }

    private function lignesDevis(array $bungalow, array $devis): array
    {
        return [
            ['Bungalow', $bungalow['nom']],
            ['Nombre de nuits', (string) $devis['nuits']],
            ['Sous-total des nuits', $devis['sousTotal']],
            $this->ligneRemise($devis['remise']),
            ['Net (après remise, hors taxe)', $devis['net']],
            ['Taxe de séjour (payée sur place)', $devis['taxe']],
            ['Total', $devis['net'] + $devis['taxe']],
            ['Acompte à verser en ligne', $devis['acompte']],
        ];
    }

    private function ligneRemise(array $remise): array
    {
        if ($remise['type'] === 'aucune') {
            return ['Remise', 'aucune'];
        }
        return ['Remise ' . $remise['type'] . ' ' . $remise['pourcentage'] . ' %', -$remise['montant']];
    }
}
