-- Tambahkan nspp_lama ke ponpes_detail jika belum ada
ALTER TABLE `ponpes_detail`
ADD COLUMN `nspp_lama` VARCHAR(50) NULL AFTER `lembaga_id`;
