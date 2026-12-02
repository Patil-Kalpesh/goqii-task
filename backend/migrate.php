<?php

require __DIR__ . '/vendor/autoload.php';

use App\Config\Migrator;
use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();

$pdo = new PDO(
    sprintf(
        'mysql:host=%s;dbname=%s;charset=utf8mb4',
        $_ENV['DB_HOST'] ?? 'localhost',
        $_ENV['DB_NAME'] ?? 'task_manager'
    ),
    $_ENV['DB_USER'] ?? 'root',
    $_ENV['DB_PASS'] ?? '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

$migrator = new Migrator($pdo, __DIR__ . '/database/migrations');

$command = $argv[1] ?? 'up';

match ($command) {
    'up'   => $migrator->migrate(),
    'down' => $migrator->rollback(),
    default => print("Unknown command \"{$command}\". Use \"up\" or \"down\".\n"),
};
