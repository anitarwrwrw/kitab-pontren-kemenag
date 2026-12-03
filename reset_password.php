<?php
require_once __DIR__ . '/config/database.php';

$db = Database::getInstance();

$hash = password_hash('admin123', PASSWORD_BCRYPT);

$stmt = $db->prepare("
    INSERT INTO users (id, nama, username, password, role) 
    VALUES (1, 'Admin Seksi PD-Pontren', 'admin', :hash, 'admin')
    ON DUPLICATE KEY UPDATE password = :hash_update, nama = 'Admin Seksi PD-Pontren'
");

$stmt->execute([':hash' => $hash, ':hash_update' => $hash]);

$stmt2 = $db->prepare("
    INSERT INTO users (id, nama, username, password, role) 
    VALUES (2, 'Kepala Kasi PD-Pontren', 'pimpinan', :hash, 'pimpinan')
    ON DUPLICATE KEY UPDATE password = :hash_update, nama = 'Kepala Kasi PD-Pontren'
");

$stmt2->execute([':hash' => $hash, ':hash_update' => $hash]);

echo "SUCCESS: Admin and Pimpinan passwords updated to 'admin123'. Hash: " . $hash;
