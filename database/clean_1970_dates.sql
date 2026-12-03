-- Bersihkan tanggal 1970-01-01 atau 0000-00-00 yang tersimpan sebelumnya menjadi NULL

UPDATE `ponpes_detail` SET `tanggal_sk` = NULL WHERE `tanggal_sk` <= '1970-01-02';
UPDATE `ponpes_detail` SET `tanggal_pengajuan` = NULL WHERE `tanggal_pengajuan` <= '1970-01-02';
UPDATE `ponpes_detail` SET `tanggal_visitasi` = NULL WHERE `tanggal_visitasi` <= '1970-01-02';
UPDATE `ponpes_detail` SET `tanggal_verval_kab` = NULL WHERE `tanggal_verval_kab` <= '1970-01-02';
UPDATE `ponpes_detail` SET `tanggal_verval_prov` = NULL WHERE `tanggal_verval_prov` <= '1970-01-02';
UPDATE `ponpes_detail` SET `tanggal_verval_pusat` = NULL WHERE `tanggal_verval_pusat` <= '1970-01-02';
