<?php

namespace App\Controllers;

use App\Config\Database;
use App\Models\Log;
use App\Models\Task;
use App\Utils\Response;
use App\Utils\Validator;
use PDO;

class TaskController
{
    private Task $taskModel;
    private Log $logModel;
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
        $this->taskModel = new Task($this->pdo);
        $this->logModel = new Log($this->pdo);
    }

    public function index(array $authUser): void
    {
        $isAdmin = $authUser['user_type'] === 'admin';
        $ownerId = $isAdmin ? null : (int) $authUser['sub'];

        $status = $_GET['status'] ?? null;
        if ($status !== null && !in_array($status, ['todo', 'in-progress', 'done'], true)) {
            Response::error('Invalid status filter', 422);
        }

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = min(100, max(1, (int) ($_GET['per_page'] ?? 10)));
        $offset = ($page - 1) * $perPage;

        $tasks = $isAdmin
            ? $this->taskModel->paginateWithOwner($status, $perPage, $offset)
            : $this->taskModel->paginate($ownerId, $status, $perPage, $offset);
        $total = $this->taskModel->count($ownerId, $status);

        Response::success($tasks, 'Tasks retrieved successfully', 200, [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => (int) ceil($total / $perPage),
        ]);
    }

    public function store(array $authUser): void
    {
        $data = self::body();
        $isAdmin = $authUser['user_type'] === 'admin';
        $userId = (int) $authUser['sub'];

        $v = new Validator($data, [
            'task_title' => 'required|max:200',
            'task_description' => 'max:5000',
            'status' => 'in:todo,in-progress,done',
            'priority' => 'in:low,medium,high',
            'due_date' => 'date',
            'owner_id' => 'integer',
        ]);

        if ($v->fails()) {
            Response::validationError($v->errors());
        }

        $ownerId = $isAdmin && !empty($data['owner_id']) ? (int) $data['owner_id'] : $userId;

        $taskId = $this->taskModel->create([
            'task_title' => $data['task_title'],
            'task_description' => $data['task_description'] ?? null,
            'status' => $data['status'] ?? 'todo',
            'priority' => $data['priority'] ?? 'medium',
            'due_date' => $data['due_date'] ?? null,
            'owner_id' => $ownerId,
            'created_by' => $userId,
        ]);

        $task = $this->taskModel->findById($taskId);

        if ($isAdmin) {
            $this->logModel->record($userId, 'create', 'tbl_tasks', $taskId, $task);
        }

        Response::success($task, 'Task created successfully', 201);
    }

    public function update(array $authUser, int $id): void
    {
        $existing = $this->taskModel->findById($id);
        if (!$existing) {
            Response::notFound('Task not found');
        }

        $isAdmin = $authUser['user_type'] === 'admin';
        $userId = (int) $authUser['sub'];

        if (!$isAdmin && (int) $existing['owner_id'] !== $userId) {
            Response::forbidden('You do not have permission to modify this task');
        }

        $data = self::body();

        $v = new Validator($data, [
            'task_title' => 'max:200',
            'task_description' => 'max:5000',
            'status' => 'in:todo,in-progress,done',
            'priority' => 'in:low,medium,high',
            'due_date' => 'date',
            'owner_id' => 'integer',
        ]);

        if ($v->fails()) {
            Response::validationError($v->errors());
        }

        $updateData = array_intersect_key($data, array_flip([
            'task_title', 'task_description', 'status', 'priority', 'due_date',
        ]));

        if ($isAdmin && array_key_exists('owner_id', $data) && $data['owner_id'] !== '') {
            $updateData['owner_id'] = (int) $data['owner_id'];
        }

        $updateData['updated_by'] = $userId;

        $this->taskModel->update($id, $updateData);
        $task = $this->taskModel->findById($id);

        if ($isAdmin) {
            $this->logModel->record($userId, 'update', 'tbl_tasks', $id, $task);
        }

        Response::success($task, 'Task updated successfully');
    }

    public function destroy(array $authUser, int $id): void
    {
        $existing = $this->taskModel->findById($id);
        if (!$existing) {
            Response::notFound('Task not found');
        }

        $isAdmin = $authUser['user_type'] === 'admin';
        $userId = (int) $authUser['sub'];

        if (!$isAdmin && (int) $existing['owner_id'] !== $userId) {
            Response::forbidden('You do not have permission to delete this task');
        }

        $this->taskModel->delete($id);

        if ($isAdmin) {
            $this->logModel->record($userId, 'delete', 'tbl_tasks', $id, $existing);
        }

        Response::success(null, 'Task deleted successfully');
    }

    private static function body(): array
    {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
