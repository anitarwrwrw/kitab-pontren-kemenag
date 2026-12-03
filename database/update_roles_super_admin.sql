-- Tambah role super_admin ke tabel users dan migrasikan akun admin utama

ALTER TABLE `users`
MODIFY COLUMN `role` ENUM('super_admin', 'admin', 'pimpinan', 'operator_lembaga', 'koordinator_kecamatan', 'koordinator_kabupaten') NOT NULL;

UPDATE `users`
SET `role` = 'super_admin'
WHERE `id` = 1 OR `username` = 'admin';
