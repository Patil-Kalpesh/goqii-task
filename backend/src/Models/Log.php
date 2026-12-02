<?php

namespace App\Models;

use PDO;

class Log
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function record(?int $adminId, string $actionType, ?string $targetTable, ?int $targetId, array $jsonDump = []): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO tbl_logs (admin_id, action_type, target_table, target_id, json_dump)
             VALUES (:admin_id, :action_type, :target_table, :target_id, :json_dump)"
        );
        $stmt->execute([
            'admin_id' => $adminId,
            'action_type' => $actionType,
            'target_table' => $targetTable,
            'target_id' => $targetId,
            'json_dump' => json_encode($jsonDump),
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}
