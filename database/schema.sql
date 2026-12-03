-- Skema Database Kitab PD-Pontren Kemenag Kabupaten Jombang

CREATE TABLE IF NOT EXISTS `ref_kecamatan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_kecamatan` VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lembaga` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nomor_statistik` VARCHAR(50) NOT NULL UNIQUE,
  `jenis_portal` ENUM('ponpes', 'lpq', 'mdt', 'pdf', 'spm', 'pkpps') NOT NULL,
  `jenjang` VARCHAR(50) NOT NULL,
  `nama_lembaga` VARCHAR(255) NOT NULL,
  `alamat` TEXT NULL,
  `kelurahan` VARCHAR(100) NULL,
  `kecamatan_id` INT NULL,
  `status_lembaga` ENUM('aktif', 'tidak_aktif', 'aktif_dalam_catatan') DEFAULT 'aktif',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_lembaga_kecamatan` FOREIGN KEY (`kecamatan_id`) REFERENCES `ref_kecamatan` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ponpes_detail` (
  `lembaga_id` INT PRIMARY KEY,
  `nspp_lama` VARCHAR(50) NULL,
  `nspp_baru` VARCHAR(50) NULL,
  `nama_pendiri` VARCHAR(255) NULL,
  `nama_kyai` VARCHAR(255) NULL,
  `nik_kyai` VARCHAR(30) NULL,
  `nama_yayasan` VARCHAR(255) NULL,
  `npwp` VARCHAR(50) NULL,
  `tahun_berdiri` VARCHAR(10) NULL,
  `status_lahan` VARCHAR(100) NULL,
  `jenis_pesantren` VARCHAR(100) NULL,
  `jenis_pendiri` VARCHAR(100) NULL,
  `afiliasi_ormas` VARCHAR(100) NULL,
  `status_pengajuan` VARCHAR(100) NULL,
  `nomor_sk` VARCHAR(100) NULL,
  `tanggal_sk` DATE NULL,
  `tanggal_verval_kab` DATE NULL,
  `tanggal_verval_prov` DATE NULL,
  `tanggal_verval_pusat` DATE NULL,
  `petugas_visitasi` VARCHAR(255) NULL,
  `tanggal_visitasi` DATE NULL,
  CONSTRAINT `fk_ponpes_lembaga` FOREIGN KEY (`lembaga_id`) REFERENCES `lembaga` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lpq_detail` (
  `lembaga_id` INT PRIMARY KEY,
  `nslpq` VARCHAR(50) NULL,
  `jenjang_lpq` ENUM('tkq', 'tpq', 'tqa', 'pesantren_takhassus') NOT NULL DEFAULT 'tpq',
  `tanggal_ijop` DATE NULL,
  `kelengkapan_data` ENUM('lengkap', 'tidak_lengkap') DEFAULT 'lengkap',
  CONSTRAINT `fk_lpq_lembaga` FOREIGN KEY (`lembaga_id`) REFERENCES `lembaga` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(150) NOT NULL,
  `username` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'pimpinan', 'operator_lembaga', 'koordinator_kecamatan') NOT NULL,
  `lembaga_id` INT NULL UNIQUE,
  `kecamatan_id` INT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_users_lembaga` FOREIGN KEY (`lembaga_id`) REFERENCES `lembaga` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_users_kecamatan` FOREIGN KEY (`kecamatan_id`) REFERENCES `ref_kecamatan` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `lpq_approval_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `lembaga_id` INT NOT NULL,
  `diajukan_oleh` INT NOT NULL,
  `tanggal_pengajuan` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('menunggu_verifikasi_kecamatan', 'menunggu_approval_kabupaten', 'disetujui', 'ditolak') DEFAULT 'menunggu_verifikasi_kecamatan',
  `diverifikasi_kecamatan_oleh` INT NULL,
  `tanggal_verval_kecamatan` DATETIME NULL,
  `disetujui_kabupaten_oleh` INT NULL,
  `tanggal_verval_kabupaten` DATETIME NULL,
  `catatan` TEXT NULL,
  CONSTRAINT `fk_log_lembaga` FOREIGN KEY (`lembaga_id`) REFERENCES `lembaga` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_log_pengaju` FOREIGN KEY (`diajukan_oleh`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_log` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tabel` VARCHAR(100) NOT NULL,
  `record_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `aksi` VARCHAR(50) NOT NULL,
  `data_sebelum` JSON NULL,
  `data_sesudah` JSON NULL,
  `timestamp` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
