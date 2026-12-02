<?php

use PDO;

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE tbl_tasks (
                id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                task_title       VARCHAR(200)     NOT NULL,
                task_description TEXT             NULL,
                status           ENUM('todo','in-progress','done') NOT NULL DEFAULT 'todo',
                priority         ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
                due_date         DATE             NULL,
                owner_id         BIGINT UNSIGNED  NOT NULL,
                created_at       TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at       TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP
                                                  ON UPDATE CURRENT_TIMESTAMP,
                created_by       BIGINT UNSIGNED  NULL,
                updated_by       BIGINT UNSIGNED  NULL,

                KEY idx_tasks_owner_status (owner_id, status),
                KEY idx_tasks_due_date (due_date),

                CONSTRAINT fk_tasks_owner       FOREIGN KEY (owner_id)    REFERENCES tbl_users(id) ON DELETE CASCADE,
                CONSTRAINT fk_tasks_created_by  FOREIGN KEY (created_by) REFERENCES tbl_users(id) ON DELETE SET NULL,
                CONSTRAINT fk_tasks_updated_by  FOREIGN KEY (updated_by) REFERENCES tbl_users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS tbl_tasks");
    }
};
