# Blueprint Implementasi Role & Hak Akses — Kitab PD-Pontren

Dokumen ini menjadi acuan pengerjaan pembaruan role dan hak akses pada aplikasi **Kitab PD-Pontren Kemenag Kabupaten Jombang** tanpa mengubah logika atau fitur lain di luar cakupan permintaan.

---

## 1. Matriks Hak Akses Target

| Role | Dashboard (`home.php`) | Ponpes | LPQ | MDT / PDF / SPM / PKPPS | Informasi | Import, Template & Users |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **User Publik** *(belum login)* | Landing Page Publik | Baca + Detail `👁️` *(tanpa Edit)* | Baca *(kolom Aksi disembunyikan)* | Baca *(kolom Aksi disembunyikan)* | Baca | Diblokir (redirect login) |
| **`pimpinan`** | Dashboard *(sama dengan Admin)* | Baca + Detail `👁️` *(tanpa Edit)* | Baca *(kolom Aksi disembunyikan)* | Baca *(kolom Aksi disembunyikan)* | Baca | Diblokir (`403`) |
| **`admin` (FKPQ)** | Dashboard *(sama dengan Pimpinan)* | Baca + Detail `👁️` *(tanpa Edit)* | **Edit saja** *(tanpa Tambah/Hapus)* | Baca *(kolom Aksi disembunyikan)* | Baca | Diblokir (`403`) |
| **`super_admin`** | Dashboard + Tombol Import + Sidebar Admin | **Penuh** (Tambah, Edit, Hapus, Bulk/All) | **Penuh** (Tambah, Edit, Hapus) | **Penuh** (Tambah, Edit, Hapus) | **Penuh** (Terbit & Hapus) | **Penuh** |

> **Catatan:** Role lama (`operator_lembaga`, `koordinator_kecamatan`, `koordinator_kabupaten`) tetap dipertahankan di ENUM database tanpa dihapus.

---

## 2. Rencana Perubahan Per Komponen

### Tahap 1 — Migrasi Database
- **File Baru:** `database/update_roles_super_admin.sql`
  1. Memperbarui kolom `role` pada tabel `users` agar mencakup `'super_admin'`:
     ```sql
     ALTER TABLE `users`
     MODIFY COLUMN `role` ENUM('super_admin', 'admin', 'pimpinan', 'operator_lembaga', 'koordinator_kecamatan', 'koordinator_kabupaten') NOT NULL;
     ```
  2. Memigrasikan akun admin utama bawaan (`id = 1` / `username = 'admin'`) menjadi `'super_admin'` agar akses penuh tidak terputus:
     ```sql
     UPDATE `users` SET `role` = 'super_admin' WHERE `id` = 1 OR `username` = 'admin';
     ```

### Tahap 2 — Navigasi & Dashboard
- **`views/layout/header.php`:**
  - Ubah pengecekan menu sidebar **Pengaturan Admin** (`Manajemen Akun User` & `Import Excel`) dari `$user['role'] === 'admin'` menjadi `$user['role'] === 'super_admin'`.
- **`views/home.php`:**
  - Pertahankan satu tampilan dashboard yang sama untuk seluruh user yang sudah login (`pimpinan`, `admin` FKPQ, `super_admin`).
  - Ubah tombol `📥 Import Excel (.xlsx)` di banner atas agar hanya tampil untuk `$role === 'super_admin'`.

### Tahap 3 — Modul Khusus Super Admin
- **`controllers/users.php`:**
  - Ubah `Auth::requireRole(['admin'])` menjadi `Auth::requireRole(['super_admin'])`.
  - Tambahkan opsi `<option value="super_admin">Super Admin (Akses Penuh)</option>` dan perbarui label `admin` menjadi `Admin FKPQ (Edit Data LPQ)` di modal form user.
- **`controllers/import.php` & `controllers/download_template.php`:**
  - Ubah `Auth::requireRole(['admin'])` menjadi `Auth::requireRole(['super_admin'])`.

### Tahap 4 — Portal Lembaga & Informasi
1. **Portal LPQ (`controllers/lpq.php`):**
   - **Backend (`POST`):**
     - `create`: hanya `super_admin` (dan `operator_lembaga` lama). `admin` (FKPQ) ditolak.
     - `update`: wajib validasi role eksplisit `in_array($role, ['super_admin', 'admin', 'operator_lembaga'])` untuk menutup celah agar `pimpinan` maupun role lain tidak bisa menembak `POST update`.
     - `delete`: hanya `super_admin`. `admin` (FKPQ) ditolak.
   - **UI:**
     - Tombol `Import Excel` & `+ Tambah LPQ Baru`: hanya `super_admin` (dan `operator_lembaga` lama untuk tambah).
     - Kolom `Aksi` hanya ditampilkan jika user memiliki izin edit atau hapus; disembunyikan sepenuhnya untuk **User Publik** dan **`pimpinan`**.
     - Tombol `Hapus` hanya tampil untuk `super_admin`.

2. **Portal Pondok Pesantren (`controllers/ponpes.php`):**
   - **Backend (`POST`):** Ubah `'admin'` menjadi `'super_admin'` pada semua aksi (`create`, `update`, `delete`, `bulk_delete`, `delete_all`).
   - **UI:**
     - Tombol `Import Excel`, `Tambah Ponpes`, checkbox & tombol `Hapus Terpilih` / `Hapus Semua`: hanya `super_admin`.
     - Tombol `✏️` (Edit): hanya `super_admin` (dan `operator_lembaga` lama); disembunyikan untuk **User Publik**, **`pimpinan`**, dan **`admin` (FKPQ)**.
     - Tombol `👁️` (Lihat Detail): tetap tampil untuk semua pengguna termasuk User Publik.

3. **Portal MDT, PDF, SPM, PKPPS (`controllers/formal_nonformal.php`):**
   - **Backend (`POST`):** Ubah `'admin'` menjadi `'super_admin'` pada aksi `create`, `update`, `delete`.
   - **UI:**
     - Tombol `Import Excel`, `Tambah Lembaga`, `Hapus`: hanya `super_admin`.
     - Kolom `Aksi` (`✏️` & `🗑️`) hanya ditampilkan untuk `super_admin` (dan `operator_lembaga` lama); disembunyikan sepenuhnya untuk **User Publik**, **`pimpinan`**, dan **`admin` (FKPQ)**.

4. **Informasi & Pengumuman (`controllers/informasi.php`):**
   - **Backend (`POST`) & UI:** Ubah `in_array($role, ['admin', 'pimpinan'])` menjadi `$role === 'super_admin'`, sehingga `pimpinan` dan `admin` (FKPQ) murni *read-only* pada halaman informasi.

---

## 3. Checklist Verifikasi Setelah Eksekusi

1. **User Publik (tanpa login):**
   - Pastikan Landing Page publik dan seluruh portal (`ponpes`, `lpq`, `mdt`, `pdf`, `spm`, `pkpps`, `informasi`) hanya menampilkan data tanpa tombol Tambah/Edit/Hapus.
   - Pastikan akses langsung ke `?page=users` dan `?page=import` diarahkan ke halaman login.
2. **Role `pimpinan`:**
   - Pastikan dashboard tampil sama (statistik, akses cepat, audit log) tanpa tombol `Import Excel` dan tanpa menu `Pengaturan Admin`.
   - Pastikan tidak ada tombol Tambah/Edit/Hapus di seluruh portal maupun di `informasi`.
3. **Role `admin` (FKPQ):**
   - Pastikan dashboard tampil sama dengan `pimpinan`.
   - Pastikan di portal `lpq` hanya muncul tombol `Edit` (tanpa Tambah, Hapus, dan Import).
   - Pastikan di portal lain (`ponpes`, `mdt`, `pdf`, `spm`, `pkpps`, `informasi`) tidak ada tombol Edit/Tambah/Hapus.
4. **Role `super_admin`:**
   - Pastikan seluruh fitur CRUD di semua portal, Manajemen User, Import Excel, Download Template, dan Informasi berfungsi penuh.
