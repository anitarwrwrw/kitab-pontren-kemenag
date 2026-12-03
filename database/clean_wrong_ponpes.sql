-- Hapus data ponpes lama hasil impor yang tergeser kolomnya
DELETE FROM `lembaga` WHERE `jenis_portal` = 'ponpes';
DELETE FROM `ponpes_detail`;
