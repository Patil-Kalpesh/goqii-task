<?php

namespace App\Middleware;

use App\Utils\Response;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\SignatureInvalidException;
use UnexpectedValueException;

class AuthMiddleware
{
    public static function handle(): array
    {
        $header = self::getAuthorizationHeader();

        if (!$header || !preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            Response::unauthorized('Missing or malformed Authorization header');
        }

        $token = $matches[1];
        $secret = $_ENV['JWT_SECRET'] ?? '';

        try {
            $decoded = JWT::decode($token, new Key($secret, 'HS256'));
            return (array) $decoded;
        } catch (ExpiredException $e) {
            Response::unauthorized('Token has expired');
        } catch (SignatureInvalidException $e) {
            Response::unauthorized('Invalid token signature');
        } catch (UnexpectedValueException | \Throwable $e) {
            Response::unauthorized('Invalid token');
        }
    }

    private static function getAuthorizationHeader(): ?string
    {
        $headers = null;

        if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $headers = $_SERVER['HTTP_AUTHORIZATION'];
        } elseif (function_exists('apache_request_headers')) {
            $requestHeaders = apache_request_headers();
            $requestHeaders = array_combine(
                array_map('ucwords', array_keys($requestHeaders)),
                array_values($requestHeaders)
            );
            if (isset($requestHeaders['Authorization'])) {
                $headers = $requestHeaders['Authorization'];
            }
        }

        return $headers;
    }
}
