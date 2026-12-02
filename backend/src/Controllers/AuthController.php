<?php

namespace App\Controllers;

use App\Config\Database;
use App\Models\PasswordReset;
use App\Models\User;
use App\Utils\Response;
use App\Utils\Validator;
use Firebase\JWT\JWT;

class AuthController
{
    private User $userModel;
    private PasswordReset $passwordResetModel;

    public function __construct()
    {
        $this->userModel = new User(Database::getConnection());
        $this->passwordResetModel = new PasswordReset(Database::getConnection());
    }

    public function register(): void
    {
        $data = self::body();

        $v = new Validator($data, [
            'name' => 'required|max:150',
            'email' => 'required|email|max:191',
            'password' => 'required|min:6',
            'phone' => 'max:20',
        ]);

        if ($v->fails()) {
            Response::validationError($v->errors());
        }

        if ($this->userModel->findByEmail($data['email'])) {
            Response::error('An account with this email already exists', 409);
        }

        $userId = $this->userModel->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => password_hash($data['password'], PASSWORD_BCRYPT),
            'user_type' => 'user',
            'status' => 'active',
        ]);

        $user = $this->userModel->findById($userId);
        unset($user['password']);

        Response::success($user, 'Registration successful', 201);
    }

    public function login(): void
    {
        $data = self::body();

        $v = new Validator($data, [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($v->fails()) {
            Response::validationError($v->errors());
        }

        $user = $this->userModel->findByEmail($data['email']);

        if (!$user || !password_verify($data['password'], $user['password'])) {
            Response::error('Invalid email or password', 401);
        }

        if ($user['status'] !== 'active') {
            Response::forbidden('This account has been deactivated');
        }

        // echo "hello";die;
        $token = self::issueToken($user);
        unset($user['password']);

        Response::success([
            'token' => $token,
            'user' => $user,
        ], 'Login successful');
    }


    public function logout(): void
    {
        Response::success(null, 'Logged out successfully');
    }

    /**
     * Generates a one-time reset token for the account, if it exists.
     *
     * No email service is configured for this project, so the token is
     * returned directly in the response instead of being emailed — the
     * frontend surfaces it as a "dev mode" reset link. In a production
     * setup this would be emailed instead and never included in the
     * response body.
     */
    public function forgotPassword(): void
    {
        $data = self::body();

        $v = new Validator($data, [
            'email' => 'required|email',
        ]);

        if ($v->fails()) {
            Response::validationError($v->errors());
        }

        $user = $this->userModel->findByEmail($data['email']);
        $result = null;

        if ($user) {
            $token = bin2hex(random_bytes(32));

            $this->passwordResetModel->deleteByUser((int) $user['id']);
            $reset = $this->passwordResetModel->create((int) $user['id'], hash('sha256', $token), 30);

            $result = [
                'reset_token' => $token,
                'expires_at' => $reset['expires_at'],
            ];
        }

        Response::success(
            $result,
            'If an account exists for that email, password reset instructions have been generated.'
        );
    }

    public function resetPassword(): void
    {
        $data = self::body();

        $v = new Validator($data, [
            'token' => 'required',
            'password' => 'required|min:6',
        ]);

        if ($v->fails()) {
            Response::validationError($v->errors());
        }

        $reset = $this->passwordResetModel->findValidByTokenHash(hash('sha256', $data['token']));

        if (!$reset) {
            Response::error('This reset link is invalid or has expired', 400);
        }

        $this->userModel->updatePassword((int) $reset['user_id'], password_hash($data['password'], PASSWORD_BCRYPT));
        $this->passwordResetModel->deleteByUser((int) $reset['user_id']);

        Response::success(null, 'Password has been reset successfully. You can now sign in.');
    }

    private static function issueToken(array $user): string
    {
        $now = time();
        $expiry = (int) ($_ENV['JWT_EXPIRY_SECONDS'] ?? 3600);

        $payload = [
            'sub' => (int) $user['id'],
            'email' => $user['email'],
            'name' => $user['name'],
            'user_type' => $user['user_type'],
            'iat' => $now,
            'exp' => $now + $expiry,
        ];

        return JWT::encode($payload, $_ENV['JWT_SECRET'], 'HS256');
    }

    private static function body(): array
    {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
