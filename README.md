# CampusCare — Campus Service & Facility Management

Aplikasi web untuk melaporkan kerusakan fasilitas kampus dan memantau penanganannya.
Dibuat dengan **PHP Native (PDO)**, **MySQL 8**, dan **Tailwind CSS (CDN)**.

Proyek Akhir Mata Kuliah Pemrograman Berbasis Platform — Fakultas Sains dan Teknologi.

| Nama | NIM |
|---|---|
| Syauqi Radhi Athallah | 12409011010004 |
| Muhammad Oktafriansyah | 12409011050122 |
| Muhammad Zaidan Zuhdi | 12409011050128 |

Dosen pengampu: Hendra Bayu Suseno

## Kebutuhan

- PHP 8.1 atau lebih baru dengan ekstensi `pdo_mysql`, `gd`, `mbstring` (opsional `fileinfo`)
- MySQL 8.x
- Browser modern (Chrome / Edge / Firefox) dengan koneksi internet (Tailwind CDN dan Chart.js)

## Cara Menjalankan

1. Sesuaikan kredensial MySQL di `config/config.php` (`DB_USER`, `DB_PASS`).
2. Buat database, tabel, dan data contoh:

   ```bash
   php database/install.php
   ```

3. Jalankan server bawaan PHP dari folder proyek:

   ```bash
   php -S localhost:8000
   ```

4. Buka <http://localhost:8000>.

> Installer akan **menghapus dan membuat ulang** semua tabel di database `campus_service`.

## Akun Demo

| Role | Email | Password |
|---|---|---|
| Admin | admin@campus.test | admin123 |
| Petugas | petugas@campus.test | petugas123 |
| Petugas | petugas2@campus.test | petugas123 |
| Pelapor (mahasiswa) | pelapor@campus.test | pelapor123 |
| Pelapor (dosen) | dosen@campus.test | pelapor123 |
| Pelapor (mahasiswa) | fajar@campus.test | pelapor123 |

## Fitur

**Fitur utama**
- Login & register (password di-hash, CSRF token, session regenerate)
- Form pelaporan kerusakan + upload foto JPG/JPEG/PNG (maks. 2 MB, divalidasi ekstensi + MIME + `getimagesize`)
- CRUD laporan, fasilitas, gedung, kategori, dan pengguna
- Kategori: Ruang Kelas, Laboratorium, Komputer, Jaringan Internet, AC, Proyektor, Lift, Fasilitas Lainnya
- Lokasi berdasarkan gedung, lantai, dan ruangan
- Status: Menunggu, Diproses, Selesai, Ditolak
- Pencarian berdasarkan kata kunci, kategori, lokasi, status, dan rentang tanggal
- Hak akses Admin, Petugas, Pelapor
- Language switcher Indonesia / English

**Fitur bonus**
- Dashboard statistik (Chart.js): per status, per kategori, tren 6 bulan, per gedung
- Notifikasi saat status berubah / komentar baru / laporan baru
- Komentar antara pelapor dan petugas
- Riwayat pengaduan per pengguna
- Pagination
- Rating 1–5 bintang setelah laporan selesai

## Struktur Folder

```
project-uas/
├── index.php              Landing page
├── dashboard.php          Dashboard + statistik
├── notifications.php      Notifikasi
├── profile.php            Profil & ganti password
├── lang.php               Ganti bahasa
├── config/config.php      Konfigurasi DB & aplikasi
├── includes/              Helper, auth, layout, ikon, i18n
├── lang/                  id.php, en.php
├── auth/                  login, register, logout
├── reports/               CRUD laporan, detail, riwayat
├── facilities/            CRUD fasilitas (admin)
├── buildings/             CRUD gedung (admin)
├── categories/            CRUD kategori (admin)
├── users/                 Kelola pengguna (admin)
├── assets/                CSS, JS, logo
├── uploads/reports/       Foto laporan
├── database/              schema.sql + install.php
└── docs/                  Modul tutorial + screenshot
```
