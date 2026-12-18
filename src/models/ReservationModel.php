<?php
declare(strict_types=1);

namespace Bungalows\models;

use PDO;

class ReservationModel
{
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
}
