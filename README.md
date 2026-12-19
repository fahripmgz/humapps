# Aplikasi Kas Donasi

Aplikasi sederhana untuk mencatat dan melaporkan keluar-masuk dana lembaga (masjid, yayasan, panitia). Dana **operasional** dan dana **pembangunan** dipisah, masing-masing punya saldo sendiri. Dibangun dengan **PHP + MySQL** (API) dan **Vue 3** (tampilan).

## Fitur

- **Dua pos dana**: operasional dan pembangunan, dengan saldo, pemasukan, dan pengeluaran yang terpisah.
- **Banyak akun kas**: kas tunai dan beberapa rekening bank. Saldo terlihat per dana dan per akun.
- **Pindah dana / setor**: setor tunai ke bank, tarik tunai, atau pinjam antar pos, dan semuanya tercatat.
- **Foto bukti / nota**: foto atau PDF per transaksi. Foto diperkecil otomatis (maks. 1600 px).
- **Persetujuan ketua** (opsional, diatur di Pengaturan): pengeluaran di atas batas tertentu berstatus *menunggu* dan belum mengurangi saldo sampai disetujui. Bendahara tidak bisa menyetujui pengeluarannya sendiri.
- **Laporan publik**: jamaah bisa melihat ringkasan, rekap bulanan, dan riwayat transaksi tanpa login. Fitur ini bisa dimatikan.
- **Unduh PDF dan Excel** per bulan atau seluruh periode, plus **salin laporan untuk WhatsApp**.
- **Progres dana pembangunan** dibanding target.
- **Log aktivitas**: siapa mencatat, mengubah, menghapus, atau menyetujui.

## Peran pengguna

| Peran | Bisa |
|---|---|
| Publik (tanpa login) | Melihat laporan, bukti, dan mengunduh PDF/Excel (jika laporan publik aktif) |
| Ketua | Semua yang publik bisa, plus menyetujui/menolak pengeluaran dan melihat log |
| Bendahara | Mencatat/mengubah/menghapus transaksi, mengelola akun kas, pengaturan, dan pengguna |

## Struktur folder

```
api/            API PHP (tanpa framework, PHP 8.0+)
  index.php     router
  src/          logika (core.php, handlers.php)
  storage/      tempat file bukti (dilindungi .htaccess)
  config.example.php
database/
  schema.sql    struktur tabel MySQL
frontend/       kode sumber Vue 3 (Vite)
public/         hasil build frontend, siap diunggah
```

## Instalasi di hosting (cPanel / shared hosting)

Kebutuhan: PHP 8.0+ dengan ekstensi `pdo_mysql`, `fileinfo`, dan `gd` (untuk memperkecil foto), MySQL 5.7+ atau MariaDB 10.3+, serta Apache dengan `mod_rewrite`.

1. **Buat database** di cPanel (MySQL Databases), lalu buat user dan beri akses penuh ke database itu.
2. **Import struktur tabel**: buka phpMyAdmin, pilih database, lalu Import file `database/schema.sql`.
3. **Unggah file** ke `public_html` (atau subfolder) dengan susunan:
   ```
   public_html/
     index.html      <- dari folder public/
     assets/         <- dari folder public/
     api/            <- seluruh folder api/
   ```
4. **Buat konfigurasi**: di `public_html/api/`, salin `config.example.php` menjadi `config.php`, lalu isi nama database, user, dan kata sandinya.
5. Pastikan folder `api/storage/bukti` bisa ditulis oleh PHP (permission 755 atau 775).
6. Buka alamat situs. Halaman **Siapkan aplikasi** muncul untuk membuat akun bendahara pertama.
7. Di menu **Akun & pengaturan**: tambahkan akun kas (Kas tunai, Rekening BSI, dan lainnya), isi nama lembaga dan target pembangunan, lalu tambahkan pengguna **ketua** jika persetujuan dipakai.
8. Catat saldo awal tiap dana di tiap akun sebagai **Pemasukan** dengan kategori **Saldo awal**.

> **Disarankan:** jika hosting mengizinkan, pindahkan folder bukti ke luar `public_html` dan ubah `upload_dir` di `config.php`. Selalu gunakan HTTPS (SSL gratis tersedia di kebanyakan cPanel).

## Pengembangan lokal

```bash
# 1. Database
mysql -u root -e "CREATE DATABASE kas_donasi CHARACTER SET utf8mb4"
mysql -u root kas_donasi < database/schema.sql
cp api/config.example.php api/config.php   # lalu sesuaikan

# 2. API (dari folder root repo)
php -S 127.0.0.1:8080 -t .

# 3. Frontend (terminal lain)
cd frontend
npm install
npm run dev        # buka http://localhost:5173, /api diteruskan ke :8080
npm run build      # hasil ke folder public/
```

Untuk frontend dan API di domain berbeda, set `VITE_API_URL` saat build (misalnya `VITE_API_URL=https://kas.contoh.org/api npm run build`) dan daftarkan alamat frontend di `allowed_origins` pada `config.php`.

## Ringkasan API

| Metode | Jalur | Akses |
|---|---|---|
| GET | `/api/me` | semua |
| POST | `/api/setup`, `/api/login`, `/api/logout` | semua |
| GET | `/api/data` | publik / login |
| GET | `/api/bukti/{id}` | publik / login |
| POST | `/api/transaksi`, `/api/transaksi/{id}` (multipart, `bukti[]`, `hapus_bukti[]`) | bendahara |
| DELETE | `/api/transaksi/{id}` | bendahara |
| POST/PUT/DELETE | `/api/akun`, `/api/akun/{id}` | bendahara |
| PUT | `/api/pengaturan` | bendahara |
| GET/POST/PUT | `/api/pengguna`, `/api/pengguna/{id}` | bendahara |
| POST/DELETE | `/api/persetujuan/{id}` | ketua |
| GET | `/api/log` | bendahara, ketua |
| POST | `/api/password` | login |

Setiap permintaan yang mengubah data wajib membawa header `X-Requested-With: XMLHttpRequest`, sebagai perlindungan CSRF sederhana. Sesi login memakai cookie `HttpOnly` dan `SameSite=Lax`.

## Catatan keamanan

- Kata sandi disimpan dengan `password_hash` (bcrypt). Login dibatasi 5 percobaan gagal per 5 menit per sesi.
- File bukti diperiksa jenis aslinya (JPG/PNG/WEBP/GIF/PDF), diberi nama acak, dan disajikan lewat API.
- Nama akun bank tampil di laporan publik. Cukup tulis nama bank, tanpa nomor rekening lengkap.
