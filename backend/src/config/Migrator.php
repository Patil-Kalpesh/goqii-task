<?php

namespace App\Config;

use PDO;


class Migrator
{
    private PDO $pdo;
    private string $migrationsPath;

    public function __construct(PDO $pdo, string $migrationsPath)
    {
        $this->pdo = $pdo;
        $this->migrationsPath = rtrim($migrationsPath, '/');
        $this->ensureMigrationsTableExists();
    }

    private function ensureMigrationsTableExists(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS migrations (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                migration VARCHAR(255) NOT NULL,
                batch INT UNSIGNED NOT NULL,
                executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB
        ");
    }

    /** Returns migration filenames (without .php) already recorded as run. */
    private function alreadyRun(): array
    {
        $stmt = $this->pdo->query("SELECT migration FROM migrations");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /** All migration files on disk, sorted by filename (timestamp prefix). */
    private function allMigrationFiles(): array
    {
        $files = glob($this->migrationsPath . '/*.php');
        sort($files);
        return $files;
    }

    private function nextBatchNumber(): int
    {
        $stmt = $this->pdo->query("SELECT COALESCE(MAX(batch), 0) FROM migrations");
        return ((int) $stmt->fetchColumn()) + 1;
    }

    /** Run every migration that hasn't been recorded yet. */
    public function migrate(): void
    {
        $ran = $this->alreadyRun();
        $batch = $this->nextBatchNumber();
        $pending = [];

        foreach ($this->allMigrationFiles() as $file) {
            $name = basename($file, '.php');
            if (!in_array($name, $ran, true)) {
                $pending[$name] = $file;
            }
        }

        if (empty($pending)) {
            echo "Nothing to migrate. Database is up to date.\n";
            return;
        }

        foreach ($pending as $name => $file) {
            $migration = require $file;

            try {
                // Note: CREATE/DROP TABLE cause an implicit commit in MySQL,
                // so wrapping this in a PDO transaction would not make it
                // atomic anyway. Run it directly and record success after.
                $migration->up($this->pdo);

                $stmt = $this->pdo->prepare(
                    "INSERT INTO migrations (migration, batch) VALUES (:name, :batch)"
                );
                $stmt->execute(['name' => $name, 'batch' => $batch]);

                echo "Migrated:  {$name}\n";
            } catch (\Throwable $e) {
                echo "Failed:    {$name} - {$e->getMessage()}\n";
                throw $e; // stop on first failure, same as Laravel's behaviour
            }
        }
    }

    /** Roll back only the most recent batch. */
    public function rollback(): void
    {
        $stmt = $this->pdo->query("SELECT COALESCE(MAX(batch), 0) FROM migrations");
        $lastBatch = (int) $stmt->fetchColumn();

        if ($lastBatch === 0) {
            echo "Nothing to roll back.\n";
            return;
        }

        $stmt = $this->pdo->prepare(
            "SELECT migration FROM migrations WHERE batch = :batch ORDER BY id DESC"
        );
        $stmt->execute(['batch' => $lastBatch]);
        $toRollback = $stmt->fetchAll(PDO::FETCH_COLUMN);

        foreach ($toRollback as $name) {
            $file = $this->migrationsPath . '/' . $name . '.php';
            if (!file_exists($file)) {
                echo "Skipped (file missing): {$name}\n";
                continue;
            }

            $migration = require $file;

            try {
                $migration->down($this->pdo);

                $del = $this->pdo->prepare("DELETE FROM migrations WHERE migration = :name");
                $del->execute(['name' => $name]);

                echo "Rolled back: {$name}\n";
            } catch (\Throwable $e) {
                echo "Failed:      {$name} - {$e->getMessage()}\n";
                throw $e;
            }
        }
    }
}