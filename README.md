# MediSync

Aplikasi web sistem informasi manajemen klinik rawat jalan untuk menghubungkan pasien, dokter, dan administrator dalam satu alur pendaftaran, penjadwalan, pemeriksaan, dan pencatatan riwayat kunjungan.

Link Website: https://medisync.xo.je/

## Akun Demo

| Role   | Username  | Password    |
|--------|-----------|-------------|
| Admin  | `admin`   | `admin123`  |
| Dokter | `dokter1` | `dokter123` |
| Dokter | `dokter2` | `dokter123` |
| Pasien | `pasien1` | `pasien123` |
| Pasien | `pasien2` | `pasien123` |

Pasien baru juga dapat mendaftar secara mandiri melalui halaman **Registrasi** (`register.php`).

## Tech Stack

- **Backend:** PHP Native
- **Database:** MySQL (XAMPP)
- **Frontend:** Bootstrap 5.3, Bootstrap Icons, Vanilla JavaScript

## Fitur Utama

### Publik
- Halaman landing dengan ringkasan layanan dan daftar jadwal praktik dokter (`index.php`).
- Autentikasi login (`login.php`) dan registrasi mandiri pasien baru (`register.php`).

### Administrator
- **Manajemen Dokter & Pasien (`admin/users.php`):** tambah, ubah, cari, dan hapus data dokter/pasien dengan validasi format username, batas panjang input, serta proteksi integritas agar akun yang masih memiliki jadwal praktik atau riwayat kunjungan tidak terhapus oleh cascade.
- **Manajemen Jadwal Praktik (`admin/jadwal.php`):** tambah, ubah, cari, dan hapus jadwal praktik dokter dengan validasi format jam, deteksi bentrok jadwal (overlap) pada hari yang sama, serta proteksi edit/hapus jika sudah terkait data kunjungan.
- **Manajemen Kunjungan (`admin/kunjungan.php`):** pantau seluruh kunjungan dengan pencarian, filter status (`Menunggu`, `Selesai`, `Batal`) dan tanggal, validasi transisi status ketat (status `Selesai` terkunci dan tidak dapat dipilih sebelum diagnosa diisi dokter), serta hapus kunjungan.

### Dokter
- **Daftar Kunjungan Pasien (`dokter/kunjungan.php`):** lihat antrean kunjungan milik dokter bersangkutan dengan pencarian serta filter status dan tanggal.
- **Pemeriksaan Pasien (`dokter/periksa.php`):** isi/perbarui diagnosa dan resep obat dengan validasi batas panjang input, penolakan status `Batal`, serta proteksi kepemilikan dokter.

### Pasien
- **Jadwal Dokter (`pasien/jadwal.php`):** cari dokter/spesialisasi, filter berdasarkan hari praktik, dan langsung menuju form pendaftaran.
- **Pendaftaran Kunjungan (`pasien/daftar.php`):** daftar kunjungan dengan validasi tanggal kalender (`checkdate()`), pencocokan hari praktik, pencegahan pendaftaran ganda, dan validasi batas jam selesai praktik untuk hari yang sama (WIB / `Asia/Jakarta`).
- **Riwayat Kunjungan (`pasien/riwayat.php`):** cari riwayat kunjungan (dokter, keluhan, diagnosa, resep), filter status, batalkan kunjungan berstatus `Menunggu` via `POST` + CSRF, dan cetak ringkasan untuk kunjungan berstatus `Selesai`.
- **Cetak Ringkasan & Resep (`pasien/cetak.php`):** tampilan cetak A4 mandiri berbasis HTML/CSS `@media print` dengan proteksi kepemilikan pasien dan verifikasi status `Selesai`.

### Untuk Semua Role 
- **Dashboard (`dashboard.php`):** ringkasan statistik dan pintasan cepat sesuai role pengguna (`admin`, `dokter`, `pasien`).
- **Profil Mandiri (`profil.php`):** perbarui data diri (nama, spesialisasi untuk dokter, no. HP, alamat) serta ganti password dengan verifikasi password saat ini.

## Struktur Direktori

```text
.
├── .gitignore
├── README.md
├── database.sql
├── index.php
├── login.php
├── logout.php
├── register.php
├── dashboard.php
├── profil.php
├── admin/
│   ├── jadwal.php
│   ├── kunjungan.php
│   └── users.php
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── images/
│   │   └── icon.png
│   └── js/
│       └── app.js
├── config/
│   └── database.php
├── dokter/
│   ├── kunjungan.php
│   └── periksa.php
├── includes/
│   ├── footer.php
│   ├── functions.php
│   └── header.php
└── pasien/
    ├── cetak.php
    ├── daftar.php
    ├── jadwal.php
    └── riwayat.php
```

## Instalasi & Konfigurasi Lokal

### Prasyarat
- PHP Native.
- MySQL (melalui XAMPP atau lainnya).

### Langkah Instalasi

1. **Clone repositori**
   ```bash
   git clone git@github.com:aganafta1667/MediSync-PWEB-Final-Project.git
   cd final-project-pemrograman-web
   ```

2. **Impor database (`database.sql`)**
   File `database.sql` sudah menyertakan `CREATE DATABASE IF NOT EXISTS db_klinik` dan `USE db_klinik;`, sehingga dapat langsung diimpor dari kondisi database kosong:
   - **Melalui MySQL CLI (Windows/XAMPP):**
     ```cmd
     C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 < database.sql
     ```
   - **Melalui phpMyAdmin:** buka menu **Import**, pilih `database.sql`, lalu jalankan tanpa perlu membuat database secara manual terlebih dahulu.

3. **Konfigurasi koneksi & `BASE_URL` (opsional)**
   Pengaturan default di `config/database.php` menggunakan host `localhost`, user `root`, password kosong (`''`), database `db_klinik`, serta deteksi otomatis `BASE_URL` dari `DOCUMENT_ROOT`. Jika konfigurasi lokal berbeda, buat file `config/database.local.php` (otomatis diabaikan oleh `.gitignore`):
   ```php
   <?php
   return [
       'host'     => 'localhost',
       'username' => 'root',
       'password' => '',
       'database' => 'db_klinik',
       'base_url' => '/final-project-pemrograman-web',
   ];
   ```

4. **Menjalankan aplikasi**
   - **Via Apache XAMPP (`htdocs`):** letakkan folder proyek di `C:\xampp\htdocs\final-project-pemrograman-web`, nyalakan modul Apache dan MySQL di XAMPP Control Panel, lalu buka `http://localhost/final-project-pemrograman-web`.
   - **Via PHP Built-in Server:** pastikan server MySQL aktif, lalu jalankan dari root repositori:
     ```bash
     php -S 127.0.0.1:8081
     ```
     Kemudian akses `http://127.0.0.1:8081`.

