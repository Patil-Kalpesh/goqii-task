<?php

namespace App\Models;

use PDO;


class User
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM tbl_users WHERE email = :email LIMIT 1"
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM tbl_users WHERE id = :id LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO tbl_users (name, email, phone, password, user_type, status, created_by)
             VALUES (:name, :email, :phone, :password, :user_type, :status, :created_by)"
        );
        $stmt->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'user_type' => $data['user_type'] ?? 'user',
            'status' => $data['status'] ?? 'active',
            'created_by' => $data['created_by'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updatePassword(int $id, string $hashedPassword): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE tbl_users SET password = :password WHERE id = :id"
        );
        $stmt->execute(['password' => $hashedPassword, 'id' => $id]);
    }

    public function count(): int
    {
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM tbl_users");
        return (int) $stmt->fetchColumn();
    }

 
    public function allWithTaskCounts(int $limit, int $offset): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.id, u.name, u.email, u.phone, u.user_type, u.status,
                    u.created_at, u.updated_at, COUNT(t.id) AS task_count
             FROM tbl_users u
             LEFT JOIN tbl_tasks t ON t.owner_id = u.id
             GROUP BY u.id, u.name, u.email, u.phone, u.user_type, u.status, u.created_at, u.updated_at
             ORDER BY u.id DESC
             LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
