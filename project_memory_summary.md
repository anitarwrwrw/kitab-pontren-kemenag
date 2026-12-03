# Project Memory: Kitab Pontren Kemenag Jombang

Document location: [project_memory.md](file:///C:/Users/smadajo/.gemini/antigravity-ide/brain/0934d14c-6b32-4328-977d-d7f5d19179b7/project_memory.md)

## Status Terakhir & Rekapitulasi:
- **Bug Fixes**: Escape single quote modal trigger, pembersihan tanggal `1970-01-01`, penataan badge status IJOP.
- **Universal Importer & Preview**: Berkas `.xlsx` yang diunggah melalui `import.php` diparse ke tabel preview sebelum disimpan ke DB.
- **Support Format LPQ (7 Kolom)**: `NSLPQ`, `Nama LPQ`, `Jenjang`, `Wilayah`, `Tgl. IJOP`, `Data`, `Detail`.
- **Support Format MDT (10 Kolom)**: `No`, `Nomor Statistik`, `Nama Lembaga`, `Jenjang`, `Alamat`, `Nomor SK`, `Tanggal SK`, `Nomor Piagam`, `Tanggal Piagam`, `Nomor Hp`.
- **Database Table `mdt_detail`**: Menyimpan metadata rincian SK, Piagam, dan HP untuk MDT.
- **Deployment**: Seluruh perubahan telah tersimpan dan dipush ke cabang `production master`.
