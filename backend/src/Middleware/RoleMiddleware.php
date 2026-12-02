<?php

namespace App\Middleware;

use App\Utils\Response;

class RoleMiddleware
{
    public static function handle(array $authUser, array $allowedRoles): void
    {
        $userType = $authUser['user_type'] ?? null;

        if (!in_array($userType, $allowedRoles, true)) {
            Response::forbidden('You do not have permission to perform this action');
        }
    }
}
