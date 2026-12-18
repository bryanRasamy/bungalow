<?php
declare(strict_types=1);

namespace Bungalows\models;

use Bungalows\Dates;
use PDO;

class ReservationModel
{
    private const POURCENTAGE_SANS_PENALITE = 0;
    private const POURCENTAGE_TARDIVE = 30;
    private const POURCENTAGE_TRES_TARDIVE = 70;
    private const POURCENTAGE_MAXIMUM = 100;
    private const CENT = 100;
    private const SAISON_HAUTE = 150;
    private const JOURS_NORMAL_14 = 14;
    private const JOURS_NORMAL_7 = 7;
    private const JOURS_NORMAL_2 = 2;
    private const JOURS_HAUTE_28 = 28;
    private const JOURS_HAUTE_14 = 14;
    private const JOURS_HAUTE_4 = 4;
    private const HORIZON_JOURS = 365;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function compterConflits(array $demande, int $idIgnore = 0): int
    {
        $stmt = $this->db->prepare(
            "SELECT
                (SELECT COUNT(*)
                FROM reservation
                WHERE id_bungalow = :id_bungalow_reservation
                    AND statut = 'CONFIRMEE'
                    AND arrivee < :depart_reservation
                    AND depart > :arrivee_reservation
                    AND id <> :id_ignore)
                +
                (SELECT COUNT(*)
                FROM fermeture
                WHERE id_bungalow = :id_bungalow_fermeture
                    AND debut < :depart_fermeture
                    AND fin > :arrivee_fermeture)"
        );
        $stmt->execute([
            'id_bungalow_reservation' => $demande['id_bungalow'],
            'depart_reservation' => $demande['depart'],
            'arrivee_reservation' => $demande['arrivee'],
            'id_ignore' => $idIgnore,
            'id_bungalow_fermeture' => $demande['id_bungalow'],
            'depart_fermeture' => $demande['depart'],
            'arrivee_fermeture' => $demande['arrivee'],
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function compterSejoursTermines(string $email, string $jour): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*)
            FROM reservation
            WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email))
                AND statut = 'CONFIRMEE'
                AND depart <= :jour"
        );
        $stmt->execute(['email' => $email, 'jour' => $jour]);

        return (int) $stmt->fetchColumn();
    }

    public function validerClient(array $demande): array
    {
        if ($demande['nom_client'] === '' || filter_var($demande['email'], FILTER_VALIDATE_EMAIL) === false) {
            return ['Le nom et un courriel valide sont obligatoires pour réserver.'];
        }
        return [];
    }

    public function reserver(array $demande, array $montants, string $jour): ?int
    {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            if ($this->compterConflits($demande) > 0) {
                $this->db->exec('ROLLBACK');
                return null;
            }
            $id = $this->save($demande + $montants + ['cree_le' => $jour]);
            $this->db->exec('COMMIT');
            return $id;
        } catch (\Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    public function save(array $reservation): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, net, taxe, verse, cree_le)
            VALUES (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants, :net, :taxe, :verse, :cree_le)"
        );
        $stmt->execute([
            'id_bungalow' => $reservation['id_bungalow'],
            'nom_client' => $reservation['nom_client'],
            'email' => $reservation['email'],
            'arrivee' => $reservation['arrivee'],
            'depart' => $reservation['depart'],
            'adultes' => $reservation['adultes'],
            'enfants' => $reservation['enfants'],
            'net' => $reservation['net'],
            'taxe' => $reservation['taxe'],
            'verse' => $reservation['acompte'],
            'cree_le' => $reservation['cree_le'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM reservation WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $reservation = $stmt->fetch();

        return $reservation === false ? null : $reservation;
    }

    public function calculerPenalite(array $reservation, string $jour): array
    {
        $joursAvant = Dates::ecartJours($jour, $reservation['arrivee']);
        $devisModel = new DevisModel($this->db);
        $arriveeHauteSaison = $devisModel->saison($reservation['arrivee']) === self::SAISON_HAUTE;

        if ($joursAvant >= ($arriveeHauteSaison ? self::JOURS_HAUTE_28 : self::JOURS_NORMAL_14)) {
            $pourcentage = self::POURCENTAGE_SANS_PENALITE;
        } elseif ($joursAvant >= ($arriveeHauteSaison ? self::JOURS_HAUTE_14 : self::JOURS_NORMAL_7)) {
            $pourcentage = self::POURCENTAGE_TARDIVE;
        } elseif ($joursAvant >= ($arriveeHauteSaison ? self::JOURS_HAUTE_4 : self::JOURS_NORMAL_2)) {
            $pourcentage = self::POURCENTAGE_TRES_TARDIVE;
        } else {
            $pourcentage = self::POURCENTAGE_MAXIMUM;
        }

        $penalite = intdiv(
            $reservation['net'] * $pourcentage + intdiv(self::CENT, 2),
            self::CENT
        );
        $remboursement = max(0, $reservation['verse'] - $penalite);
        $resteDu = max(0, $penalite - $reservation['verse']);

        return [
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'resteDu' => $resteDu,
        ];
    }

    public function annuler(int $id, string $jour): array
    {
        $reservation = $this->getById($id);

        if ($reservation === null) {
            return ['erreurs' => ['Réservation inconnue.']];
        }

        if ($reservation['statut'] === 'ANNULEE') {
            return ['erreurs' => ['Cette réservation est déjà annulée.']];
        }

        if (Dates::lire($jour) === null) {
            return ['erreurs' => ["La date d'annulation n'est pas une vraie date (format AAAA-MM-JJ)."]];
        }

        if ($jour >= $reservation['depart']) {
            return ['erreurs' => ['Impossible d’annuler : le séjour est terminé.']];
        }

        $calcul = $this->calculerPenalite($reservation, $jour);

        $stmt = $this->db->prepare(
            "UPDATE reservation
            SET statut = 'ANNULEE',
                penalite = :penalite,
                remboursement = :remboursement,
                annulee_le = :jour
            WHERE id = :id
                AND statut = 'CONFIRMEE'"
        );
        $stmt->execute([
            'penalite' => $calcul['penalite'],
            'remboursement' => $calcul['remboursement'],
            'jour' => $jour,
            'id' => $id,
        ]);

        if ($stmt->rowCount() !== 1) {
            return ['erreurs' => ['Cette réservation est déjà annulée.']];
        }

        return ['calcul' => $calcul];
    }

    public function validerRecherche(array $recherche, string $jour): array
    {
        $erreurs = [];
        if (Dates::lire($recherche['debut']) === null) {
            $erreurs[] = "La date de début de recherche n'est pas une vraie date (format AAAA-MM-JJ).";
        } elseif ($recherche['debut'] < $jour) {
            $erreurs[] = 'La date de début de recherche est dans le passé : la date du jour est le ' . $jour . '.';
        }
        if ($recherche['nuits'] < 1 || $recherche['nuits'] > DevisModel::NUITS_MAX) {
            $erreurs[] = 'Le nombre de nuits doit être compris entre 1 et ' . DevisModel::NUITS_MAX . '.';
        }
        return $erreurs;
    }

    public function prochaineArriveeLibre(array $recherche): ?string
    {
        foreach ($this->datesCandidates($recherche) as $arrivee) {
            $demande = [
                'id_bungalow' => $recherche['id_bungalow'],
                'arrivee' => $arrivee,
                'depart' => Dates::ajouter($arrivee, $recherche['nuits']),
            ];
            if ($this->compterConflits($demande) === 0) {
                return $arrivee;
            }
        }
        return null;
    }

    public function limiteRecherche(array $recherche): string
    {
        return Dates::ajouter($recherche['debut'], self::HORIZON_JOURS);
    }

    private function datesCandidates(array $recherche): array
    {
        $stmt = $this->db->prepare(
            "SELECT :debut AS arrivee
            UNION
            SELECT depart FROM reservation
            WHERE id_bungalow = :id_bungalow_reservation
                AND statut = 'CONFIRMEE'
                AND depart > :debut_reservation
                AND depart <= :limite_reservation
            UNION
            SELECT fin FROM fermeture
            WHERE id_bungalow = :id_bungalow_fermeture
                AND fin > :debut_fermeture
                AND fin <= :limite_fermeture
            ORDER BY arrivee"
        );
        $limite = $this->limiteRecherche($recherche);
        $stmt->execute([
            'debut' => $recherche['debut'],
            'id_bungalow_reservation' => $recherche['id_bungalow'],
            'debut_reservation' => $recherche['debut'],
            'limite_reservation' => $limite,
            'id_bungalow_fermeture' => $recherche['id_bungalow'],
            'debut_fermeture' => $recherche['debut'],
            'limite_fermeture' => $limite,
        ]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
