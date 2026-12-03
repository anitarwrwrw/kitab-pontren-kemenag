-- Tambahan tabel informasi (rutin & non-rutin) serta perbaikan enum role users

ALTER TABLE `users` 
MODIFY COLUMN `role` ENUM('admin', 'pimpinan', 'operator_lembaga', 'koordinator_kecamatan', 'koordinator_kabupaten') NOT NULL;

CREATE TABLE IF NOT EXISTS `informasi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `judul` VARCHAR(255) NOT NULL,
  `kategori` ENUM('rutin', 'non_rutin') NOT NULL DEFAULT 'rutin',
  `jenis_portal` ENUM('semua', 'ponpes', 'lpq', 'mdt', 'pdf', 'spm', 'pkpps') NOT NULL DEFAULT 'semua',
  `isi` TEXT NOT NULL,
  `file_lampiran` VARCHAR(255) NULL,
  `dibuat_oleh` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_informasi_user` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
