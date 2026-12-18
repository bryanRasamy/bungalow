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
}
