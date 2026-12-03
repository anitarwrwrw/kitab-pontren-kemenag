<?php
require_once __DIR__ . '/../config/database.php';

class Audit {
    public static function log($tabel, $record_id, $user_id, $aksi, $data_sebelum = null, $data_sesudah = null) {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            INSERT INTO audit_log (tabel, record_id, user_id, aksi, data_sebelum, data_sesudah)
            VALUES (:tabel, :record_id, :user_id, :aksi, :data_sebelum, :data_sesudah)
        ");
        
        $stmt->execute([
            ':tabel' => $tabel,
            ':record_id' => $record_id,
            ':user_id' => $user_id,
            ':aksi' => $aksi,
            ':data_sebelum' => $data_sebelum ? json_encode($data_sebelum, JSON_UNESCAPED_UNICODE) : null,
            ':data_sesudah' => $data_sesudah ? json_encode($data_sesudah, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }
}
