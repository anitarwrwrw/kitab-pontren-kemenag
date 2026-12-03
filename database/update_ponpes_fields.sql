-- Update schema ponpes_detail untuk mendukung field lengkap EMIS pusat

ALTER TABLE `ponpes_detail`
ADD COLUMN `tanggal_pengajuan` DATE NULL AFTER `status_pengajuan`,
ADD COLUMN `kabupaten_kota` VARCHAR(100) DEFAULT 'Jombang' AFTER `nama_yayasan`,
ADD COLUMN `provinsi` VARCHAR(100) DEFAULT 'Jawa Timur' AFTER `kabupaten_kota`;
