<?php

namespace App\Models;

use PDO;


class Task
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

   
    public function paginate(?int $ownerId, ?string $status, int $limit, int $offset): array
    {
        $where = [];
        $params = [];

        if ($ownerId !== null) {
            $where[] = 'owner_id = :owner_id';
            $params['owner_id'] = $ownerId;
        }

        if ($status !== null) {
            $where[] = 'status = :status';
            $params['status'] = $status;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->pdo->prepare(
            "SELECT * FROM tbl_tasks {$whereSql} ORDER BY id DESC LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function count(?int $ownerId, ?string $status): int
    {
        $where = [];
        $params = [];

        if ($ownerId !== null) {
            $where[] = 'owner_id = :owner_id';
            $params['owner_id'] = $ownerId;
        }

        if ($status !== null) {
            $where[] = 'status = :status';
            $params['status'] = $status;
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM tbl_tasks {$whereSql}");
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    public function paginateWithOwner(?string $status, int $limit, int $offset): array
    {
        $where = '';
        $params = [];

        if ($status !== null) {
            $where = 'WHERE t.status = :status';
            $params['status'] = $status;
        }

        $stmt = $this->pdo->prepare(
            "SELECT t.*, u.name AS owner_name, u.email AS owner_email
             FROM tbl_tasks t
             INNER JOIN tbl_users u ON u.id = t.owner_id
             {$where}
             ORDER BY t.id DESC
             LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM tbl_tasks WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $task = $stmt->fetch();

        return $task ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO tbl_tasks
                (task_title, task_description, status, priority, due_date, owner_id, created_by)
             VALUES
                (:task_title, :task_description, :status, :priority, :due_date, :owner_id, :created_by)"
        );
        $stmt->execute([
            'task_title' => $data['task_title'],
            'task_description' => $data['task_description'] ?? null,
            'status' => $data['status'] ?? 'todo',
            'priority' => $data['priority'] ?? 'medium',
            'due_date' => $data['due_date'] ?? null,
            'owner_id' => $data['owner_id'],
            'created_by' => $data['created_by'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = ['id' => $id];

        $updatable = ['task_title', 'task_description', 'status', 'priority', 'due_date', 'owner_id'];
        foreach ($updatable as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = :{$field}";
                $params[$field] = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = 'updated_by = :updated_by';
        $params['updated_by'] = $data['updated_by'] ?? null;

        $sql = "UPDATE tbl_tasks SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);

        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM tbl_tasks WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
