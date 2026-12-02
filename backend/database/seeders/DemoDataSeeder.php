<?php

/**
 * Bulk demo-data generator used only to produce realistic EXPLAIN plans for
 * the Task 3 (database design & query optimization) writeup — this is not
 * part of the normal app seed flow (seed.php doesn't call it).
 *
 * Everything it creates is isolated and easy to remove: users are tagged
 * with @demo.test emails and tasks are only ever owned by those users, so
 * cleanup is a two-statement delete (see seed_demo_data.php --clean).
 */
return new class {
    public function run(PDO $pdo, int $userCount = 40, int $tasksPerUser = 150): void
    {
        $passwordHash = password_hash('DemoPass123', PASSWORD_BCRYPT);

        $pdo->beginTransaction();

        $insertUser = $pdo->prepare(
            "INSERT INTO tbl_users (name, email, password, user_type, status)
             VALUES (:name, :email, :password, 'user', 'active')"
        );

        $userIds = [];
        for ($i = 1; $i <= $userCount; $i++) {
            $insertUser->execute([
                'name' => "Demo User {$i}",
                'email' => "demo.user.{$i}@demo.test",
                'password' => $passwordHash,
            ]);
            $userIds[] = (int) $pdo->lastInsertId();
        }

        $statuses = ['todo', 'in-progress', 'done'];
        $priorities = ['low', 'medium', 'high'];

        $taskRows = [];
        $batchSize = 500;
        $totalInserted = 0;

        $insertBatch = function (array $rows) use ($pdo, &$totalInserted) {
            if (empty($rows)) {
                return;
            }
            $placeholders = implode(',', array_fill(0, count($rows), '(?, ?, ?, ?, ?, ?)'));
            $stmt = $pdo->prepare(
                "INSERT INTO tbl_tasks (task_title, task_description, status, priority, due_date, owner_id)
                 VALUES {$placeholders}"
            );
            $params = [];
            foreach ($rows as $row) {
                array_push($params, ...$row);
            }
            $stmt->execute($params);
            $totalInserted += count($rows);
        };

        $taskNum = 0;
        foreach ($userIds as $ownerId) {
            for ($j = 0; $j < $tasksPerUser; $j++) {
                $taskNum++;
                $dueDate = date('Y-m-d', strtotime('+' . random_int(-30, 90) . ' days'));
                $taskRows[] = [
                    "[demo] Task #{$taskNum}",
                    'Synthetic task generated for query-plan / EXPLAIN testing.',
                    $statuses[array_rand($statuses)],
                    $priorities[array_rand($priorities)],
                    $dueDate,
                    $ownerId,
                ];

                if (count($taskRows) >= $batchSize) {
                    $insertBatch($taskRows);
                    $taskRows = [];
                }
            }
        }
        $insertBatch($taskRows);

        $pdo->commit();

        echo "Seeded {$userCount} demo users and {$totalInserted} demo tasks.\n";
    }

    public function clean(PDO $pdo): void
    {
        $deletedTasks = $pdo->exec(
            "DELETE t FROM tbl_tasks t
             INNER JOIN tbl_users u ON u.id = t.owner_id
             WHERE u.email LIKE 'demo.user.%@demo.test'"
        );
        $deletedUsers = $pdo->exec("DELETE FROM tbl_users WHERE email LIKE 'demo.user.%@demo.test'");

        echo "Removed {$deletedTasks} demo tasks and {$deletedUsers} demo users.\n";
    }
};
