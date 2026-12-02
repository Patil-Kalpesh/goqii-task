<?php

use PDO;

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE tbl_users (
                id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                name          VARCHAR(150)        NOT NULL,
                email         VARCHAR(191)        NOT NULL,
                phone         VARCHAR(20)         NULL,
                password      VARCHAR(255)        NOT NULL,
                user_type     ENUM('admin','user') NOT NULL DEFAULT 'user',
                status        ENUM('active','inactive') NOT NULL DEFAULT 'active',
                created_at    TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at    TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP
                                                   ON UPDATE CURRENT_TIMESTAMP,
                created_by    BIGINT UNSIGNED     NULL,
                updated_by    BIGINT UNSIGNED     NULL,

                UNIQUE KEY uq_users_email (email),
                KEY idx_users_type (user_type),

                CONSTRAINT fk_users_created_by FOREIGN KEY (created_by) REFERENCES tbl_users(id) ON DELETE SET NULL,
                CONSTRAINT fk_users_updated_by FOREIGN KEY (updated_by) REFERENCES tbl_users(id) ON DELETE SET NULL
            ) ENGINE=InnoDB
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS tbl_users");
    }
};
