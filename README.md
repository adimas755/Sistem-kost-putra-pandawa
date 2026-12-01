# Kost Putra Pandawa

Sistem Informasi Manajemen Kost berbasis website responsif. Dibuat untuk mata kuliah Capstone Project, Program Studi Sistem Informasi, Universitas Trunojoyo Madura.

Studi kasus: Kost Putra Pandawa. Sebelumnya pengelolaan data kamar, penghuni, pembayaran, tunggakan, dan keluhan dilakukan manual. Sistem ini mengintegrasikan semuanya dengan hak akses yang berbeda untuk Pengelola dan Penghuni.

## Fitur

**Pengelola (admin)**
- Dashboard ringkasan kamar, penghuni, tagihan, dan keuangan
- Kelola data kamar dan data penghuni
- Kelola tagihan, catat pembayaran, dan pantau tunggakan
- Rekapitulasi keuangan per periode
- Kelola keluhan dan pengajuan pindah kamar

**Penghuni**
- Lihat data kamar, tagihan, tunggakan, dan riwayat pembayaran
- Bayar tagihan online (Midtrans Snap, mode sandbox)
- Ajukan keluhan dan pantau statusnya
- Ajukan pindah kamar

## Teknologi

PHP 7.4 atau lebih baru (PDO), MySQL/MariaDB, HTML, CSS, JavaScript, Font Awesome, Midtrans Snap (sandbox).

## Struktur Folder

```
admin/       halaman pengelola
penghuni/    halaman penghuni
auth/        login dan logout
api/         proses form dan integrasi Midtrans
includes/    header, sidebar, footer, fungsi bantu
assets/      CSS dan JavaScript
config.example.php   contoh konfigurasi
database.sql         skema dan data awal database
```

## Cara Menjalankan (XAMPP)

1. Salin folder proyek ke `C:\xampp\htdocs\Kostapp`.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buat database `db_kost` di phpMyAdmin, lalu import `database.sql`.
4. Salin `config.example.php` menjadi `config.php`, lalu isi:
   - `DB_USER` dan `DB_PASS` sesuai MySQL Anda
   - `MIDTRANS_CLIENT_KEY` dan `MIDTRANS_SERVER_KEY` dari akun Midtrans sandbox (opsional, hanya untuk fitur bayar online)
5. Buka `http://localhost/Kostapp/`.

## Akun Awal

Akun pengelola awal dibuat lewat data awal di `database.sql`. Ganti password segera setelah instalasi.
Akun penghuni dibuat oleh pengelola melalui menu Data Penghuni. Ganti password admin sebelum dipakai di hosting.

## Pengujian

Pengujian black box (Equivalence Partitioning dan Boundary Value Analysis) berjumlah 45 skenario, hasilnya ada di `hasil_pengujian.md` dan `hasil_pengujian.csv`. Skrip otomatisasinya adalah `run_blackbox_tests.py` (Python dan Playwright).

## Tim

Kelompok Capstone Project, Kelas B, Prodi Sistem Informasi, Universitas Trunojoyo Madura. Dosen pengampu: Yeni Kustianingsih, S.Kom., M.Kom.
