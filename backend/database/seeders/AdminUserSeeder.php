<?php


return new class {
    public function run(PDO $pdo): void
    {
        $email = 'admin@goqii.test';

        $stmt = $pdo->prepare("SELECT id FROM tbl_users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);

        if ($stmt->fetch()) {
            echo "Skipped: admin user already exists ({$email})\n";
            return;
        }

        $stmt = $pdo->prepare(
            "INSERT INTO tbl_users (name, email, password, user_type, status)
             VALUES (:name, :email, :password, 'admin', 'active')"
        );
        $stmt->execute([
            'name' => 'Admin',
            'email' => $email,
            'password' => password_hash('Admin@123', PASSWORD_BCRYPT),
        ]);

        echo "Seeded: admin user ({$email} / Admin@123)\n";
    }
};
