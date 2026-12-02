<?php

namespace App\Controllers;

use App\Config\Database;
use App\Models\User;
use App\Utils\Response;

class UserController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User(Database::getConnection());
    }

    public function index(array $authUser): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = min(100, max(1, (int) ($_GET['per_page'] ?? 10)));
        $offset = ($page - 1) * $perPage;

        $users = $this->userModel->allWithTaskCounts($perPage, $offset);
        $total = $this->userModel->count();

        Response::success($users, 'Users retrieved successfully', 200, [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => (int) ceil($total / $perPage),
        ]);
    }
}
