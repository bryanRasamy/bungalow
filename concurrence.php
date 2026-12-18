<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\models\BungalowModel;
use Bungalows\models\DevisModel;
use Bungalows\models\ReservationModel;

const FICHIER = __DIR__ . '/data/concurrence.sqlite';
const JOUR = '2026-12-18';

function baseNeuve(): void
{
    if (file_exists(FICHIER)) {
        unlink(FICHIER);
    }
    $db = connexion();
    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $db->exec(file_get_contents(__DIR__ . '/seed.sql'));
}

function connexion(): PDO
{
    $db = new PDO('sqlite:' . FICHIER);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->setAttribute(PDO::ATTR_TIMEOUT, 1);
    $db->exec('PRAGMA foreign_keys = ON');
    return $db;
}

function client(string $nom): array
{
    return [
        'id_bungalow' => 2,
        'nom_client' => $nom,
        'email' => strtolower(strtok($nom, ' ')) . '@exemple.mg',
        'arrivee' => '2027-02-10',
        'depart' => '2027-02-13',
        'adultes' => 2,
        'enfants' => 0,
    ];
}

function montants(PDO $db, array $demande): array
{
    $bungalow = (new BungalowModel($db))->getById($demande['id_bungalow']);
    return (new DevisModel($db))->calculer($demande, $bungalow, JOUR, 0)['montants'];
}

function compterSejours(PDO $db): int
{
    return (int) $db->query("SELECT COUNT(*) FROM reservation WHERE id_bungalow = 2 AND arrivee = '2027-02-10' AND statut = 'CONFIRMEE'")->fetchColumn();
}

function sansVerrou(): void
{
    echo "(a) Vérification puis insertion SANS verrou\n";
    baseNeuve();
    $connexion1 = connexion();
    $connexion2 = connexion();
    $client1 = client('Rabe Hery');
    $client2 = client('Ravelo Tiana');
    $modele1 = new ReservationModel($connexion1);
    $modele2 = new ReservationModel($connexion2);

    echo '  client 1 vérifie : ' . $modele1->compterConflits($client1) . " conflit\n";
    echo '  client 2 vérifie : ' . $modele2->compterConflits($client2) . " conflit\n";
    $modele1->save($client1 + montants($connexion1, $client1) + ['cree_le' => JOUR]);
    echo "  client 1 insère\n";
    $modele2->save($client2 + montants($connexion2, $client2) + ['cree_le' => JOUR]);
    echo "  client 2 insère\n";
    echo '  => réservations de Vanille du 10 au 13 février : ' . compterSejours($connexion1) . " (DOUBLE RÉSERVATION)\n\n";
}

function avecVerrou(): void
{
    echo "(b) Réservation protégée par BEGIN IMMEDIATE\n";
    baseNeuve();
    $connexion1 = connexion();
    $connexion2 = connexion();
    $client1 = client('Rabe Hery');
    $client2 = client('Ravelo Tiana');
    $modele1 = new ReservationModel($connexion1);
    $modele2 = new ReservationModel($connexion2);

    $connexion1->exec('BEGIN IMMEDIATE');
    echo '  client 1 prend le verrou et vérifie : ' . $modele1->compterConflits($client1) . " conflit\n";
    $modele1->save($client1 + montants($connexion1, $client1) + ['cree_le' => JOUR]);
    echo "  client 1 insère, sa transaction n'est pas encore terminée\n";

    try {
        $modele2->reserver($client2, montants($connexion2, $client2), JOUR);
        echo "  client 2 : réservation acceptée (ANORMAL)\n";
    } catch (PDOException $e) {
        echo '  client 2 appelle reserver() : refusé tant que le client 1 est en cours (' . $e->getMessage() . ")\n";
    }

    $connexion1->exec('COMMIT');
    echo "  client 1 termine (COMMIT)\n";

    $id = $modele2->reserver($client2, montants($connexion2, $client2), JOUR);
    echo '  client 2 réessaie : ' . ($id === null ? 'refusé, bungalow occupé' : 'accepté (ANORMAL)') . "\n";
    echo '  => réservations de Vanille du 10 au 13 février : ' . compterSejours($connexion1) . "\n";
}

sansVerrou();
avecVerrou();
unlink(FICHIER);
