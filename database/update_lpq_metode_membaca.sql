-- Tambah kolom metode_membaca (Dasar & Tajwid) pada tabel lpq_detail

ALTER TABLE `lpq_detail`
ADD COLUMN `metode_membaca` VARCHAR(100) NULL DEFAULT NULL AFTER `jenjang_lpq`;
