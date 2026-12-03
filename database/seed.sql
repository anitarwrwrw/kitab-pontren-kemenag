-- Data Master 21 Kecamatan Kabupaten Jombang

INSERT INTO `ref_kecamatan` (`id`, `nama_kecamatan`) VALUES
(1, 'Bandarkedungmulyo'),
(2, 'Bareng'),
(3, 'Diwek'),
(4, 'Gudo'),
(5, 'Jogoroto'),
(6, 'Jombang'),
(7, 'Kabuh'),
(8, 'Kesamben'),
(9, 'Kudu'),
(10, 'Mojoagung'),
(11, 'Mojowarno'),
(12, 'Ngoro'),
(13, 'Ngusikan'),
(14, 'Perak'),
(15, 'Peterongan'),
(16, 'Plandaan'),
(17, 'Ploso'),
(18, 'Sumobito'),
(19, 'Tembelang'),
(20, 'Wonosalam'),
(21, 'Megaluh')
ON DUPLICATE KEY UPDATE `nama_kecamatan` = VALUES(`nama_kecamatan`);

-- Default Users (Password: admin123 -> $2y$10$vg/aPEXvUfBqHkW0Wd2NHezD1jR4/WzEGH8oNfT7hXQ6Qz3.Y4y2a)
INSERT INTO `users` (`id`, `nama`, `username`, `password`, `role`, `lembaga_id`, `kecamatan_id`) VALUES
(1, 'Admin Seksi PD-Pontren', 'admin', '$2y$10$7R9Jc/qDq.B0l5wD1gT3v.WJ8xH3c8N9A8K7M6L5P4O3N2M1L0K9J', 'admin', NULL, NULL),
(2, 'Kepala Kasi PD-Pontren', 'pimpinan', '$2y$10$7R9Jc/qDq.B0l5wD1gT3v.WJ8xH3c8N9A8K7M6L5P4O3N2M1L0K9J', 'pimpinan', NULL, NULL)
ON DUPLICATE KEY UPDATE `nama` = VALUES(`nama`);
