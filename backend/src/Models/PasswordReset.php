<?php

namespace App\Models;

use PDO;

class PasswordReset
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Expiry is computed by MySQL (DATE_ADD(NOW(), ...)) rather than PHP's
     * date(), so it's compared against NOW() using the same clock it was
     * written with — PHP and MySQL can run in different timezones.
     */
    public function create(int $userId, string $tokenHash, int $ttlMinutes): array
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO tbl_password_resets (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, DATE_ADD(NOW(), INTERVAL :ttl MINUTE))"
        );
        $stmt->bindValue('user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue('token_hash', $tokenHash);
        $stmt->bindValue('ttl', $ttlMinutes, PDO::PARAM_INT);
        $stmt->execute();

        $id = (int) $this->pdo->lastInsertId();

        $select = $this->pdo->prepare("SELECT expires_at FROM tbl_password_resets WHERE id = :id");
        $select->execute(['id' => $id]);

        return ['id' => $id, 'expires_at' => $select->fetchColumn()];
    }

    public function findValidByTokenHash(string $tokenHash): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM tbl_password_resets
             WHERE token_hash = :token_hash AND expires_at > NOW()
             LIMIT 1"
        );
        $stmt->execute(['token_hash' => $tokenHash]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function deleteByUser(int $userId): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM tbl_password_resets WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $userId]);
    }
}
