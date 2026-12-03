-- Update status_ijop pada ponpes_detail untuk tracking Aktif / Kadaluarsa / Belum Ber-IJOP

ALTER TABLE `ponpes_detail`
ADD COLUMN `status_ijop` ENUM('aktif', 'kadaluarsa', 'belum_ijop') NOT NULL DEFAULT 'aktif' AFTER `nspp_baru`,
ADD COLUMN `tanggal_ijop_berakhir` DATE NULL AFTER `status_ijop`;
