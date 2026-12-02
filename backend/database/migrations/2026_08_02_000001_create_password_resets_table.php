<?php

use PDO;

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE tbl_password_resets (
                id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id       BIGINT UNSIGNED  NOT NULL,
                token_hash    CHAR(64)         NOT NULL,
                expires_at    TIMESTAMP        NOT NULL,
                created_at    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,

                KEY idx_password_resets_token (token_hash),
                KEY idx_password_resets_user (user_id),

                CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id) REFERENCES tbl_users(id) ON DELETE CASCADE
            ) ENGINE=InnoDB
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS tbl_password_resets");
    }
};
