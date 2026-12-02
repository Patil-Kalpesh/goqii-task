<?php

use PDO;

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE tbl_logs (
                id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                admin_id      BIGINT UNSIGNED  NULL,
                action_type   VARCHAR(50)      NOT NULL,
                target_table  VARCHAR(50)      NULL,
                target_id     BIGINT UNSIGNED  NULL,
                json_dump     JSON             NULL,
                created_at    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,

                KEY idx_logs_admin (admin_id),
                KEY idx_logs_action (action_type),
                KEY idx_logs_target (target_table, target_id),

                CONSTRAINT fk_logs_admin FOREIGN KEY (admin_id) REFERENCES tbl_users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS tbl_logs");
    }
};
