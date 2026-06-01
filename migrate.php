<?php
require_once __DIR__ . '/config/db.php';

try {
    $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('student','attendant','munshi','assistant_super','warden','superintendent') NOT NULL");
    echo "Users table altered.\n";
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

try {
    $pdo->exec("ALTER TABLE complaints ADD COLUMN IF NOT EXISTS reopen_count INT DEFAULT 0");
    echo "Complaints table altered.\n";
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

try {
    $hash = password_hash('munshi123', PASSWORD_DEFAULT);
    $pdo->exec("INSERT IGNORE INTO users (name, email, username, password, role, hostel_id) VALUES ('Zahir Munshi', 'munshi@hostel.com', 'munshi', '$hash', 'munshi', 1)");
    echo "Munshi user seeded.\n";
} catch (Exception $e) { echo $e->getMessage() . "\n"; }
