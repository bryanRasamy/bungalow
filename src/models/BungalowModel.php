<?php
declare(strict_types=1);

namespace Bungalows\models;

use PDO;

class BungalowModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        return $this->db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll();
    }

    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM bungalow WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $bungalow = $stmt->fetch();

        return $bungalow === false ? null : $bungalow;
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM bungalow WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
