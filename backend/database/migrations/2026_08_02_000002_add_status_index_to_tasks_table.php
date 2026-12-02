<?php

use PDO;

/**
 * The existing idx_tasks_owner_status (owner_id, status) composite index
 * can't be used for the admin "all tasks by status" listing, because that
 * query has no owner_id predicate — a composite index can only be used
 * left-to-right (leftmost-prefix rule), so a status-only filter skips it
 * entirely. See database/QUERY_OPTIMIZATION.md for the EXPLAIN evidence.
 */
return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("ALTER TABLE tbl_tasks ADD KEY idx_tasks_status (status)");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("ALTER TABLE tbl_tasks DROP KEY idx_tasks_status");
    }
};
