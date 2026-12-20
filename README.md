# Aplikasi Kas Donasi

Aplikasi sederhana untuk mencatat dan melaporkan keluar-masuk dana lembaga (masjid, yayasan, panitia). Dana **operasional** dan dana **pembangunan** dipisah, masing-masing punya saldo sendiri. Dibangun dengan **PHP + MySQL** (API) dan **Vue 3** (tampilan).

## Fitur

- **Dua pos dana tetap**: operasional dan pembangunan, dengan saldo, pemasukan, dan pengeluaran yang terpisah.
- **Program & kegiatan**: pos dana tambahan untuk kegiatan khusus seperti santunan anak yatim, qurban, atau bantuan bencana. Setiap program punya target, periode, dan **rencana alokasi** (anggaran per pos pengeluaran) dengan realisasinya. Setelah kegiatan selesai, program **ditutup**: sisa dana dialihkan otomatis ke pos lain, transaksinya terkunci, dan laporannya tetap bisa dilihat publik.
- **Banyak akun kas**: kas tunai dan beberapa rekening bank. Saldo terlihat per dana dan per akun.
- **Pindah dana / setor**: setor tunai ke bank, tarik tunai, atau pinjam antar pos, dan semuanya tercatat.
- **Foto bukti / nota**: foto atau PDF per transaksi. Foto diperkecil otomatis (maks. 1600 px).
- **Persetujuan ketua** (opsional, diatur di Pengaturan): pengeluaran di atas batas tertentu berstatus *menunggu* dan belum mengurangi saldo sampai disetujui. Bendahara tidak bisa menyetujui pengeluarannya sendiri.
- **Beranda untuk jamaah & donatur**: profil lembaga, program yang sedang berjalan, **kabar kegiatan** (tulisan + galeri foto, bisa dikaitkan ke program), angka transparansi, dan cara berdonasi dengan tombol WhatsApp. Kabar bisa disimpan sebagai draf sebelum diterbitkan.
- **Laporan publik**: jamaah bisa melihat ringkasan, rekap bulanan, dan riwayat transaksi tanpa login. Fitur ini bisa dimatikan.
- **Unduh PDF dan Excel** per bulan atau seluruh periode, plus **salin laporan untuk WhatsApp**.
- **Progres dana pembangunan** dibanding target.
- **Log aktivitas**: siapa mencatat, mengubah, menghapus, atau menyetujui.

## Beranda & kabar kegiatan

- Isi kalimat sambutan, alamat, nomor WhatsApp, dan **cara berdonasi** di **Pengaturan**. Semuanya tampil di Beranda. Baris cara berdonasi yang berisi nomor rekening otomatis mendapat tombol **Salin no.**
- **Logo lembaga** bisa diganti di **Pengaturan → Logo lembaga** (PNG/JPG/WebP, maks. 3 MB, sebaiknya persegi; PNG transparan tetap transparan). Logo tampil di header, ikon tab browser, Beranda, dan kop laporan PDF.
- **QRIS donasi** diunggah di **Pengaturan → QRIS donasi** (gambar QRIS resmi yang utuh, PNG/JPG maks. 3 MB). QRIS tampil di Beranda pada bagian donasi; jamaah bisa memperbesar dan mengunduhnya. Gambar disimpan hingga 1400 px agar kodenya tetap tajam saat dipindai.
- Beranda menampilkan slide foto dari kabar kegiatan terbaru di bagian atas. Bila belum ada kabar berfoto, dipakai latar pola geometris.
- Menu atas dan menu bawah di HP bisa **digeser** bila tidak muat di layar. Di desktop muncul tombol panah, dan menu yang sedang aktif otomatis digeser agar terlihat.
- **Susunan menu publik:** Beranda · Program · Donasi · Kabar · Laporan. Laporan punya sub-menu Ringkasan, Rekap & unduh, dan Transaksi. Pengurus mendapat tambahan Persetujuan (ketua & bendahara), Catat, dan Pengaturan (bendahara).
- **Halaman Donasi** (`#/donasi`) berisi QRIS, rekening, konfirmasi WhatsApp, langkah berdonasi, dan program berjalan. Tujuan donasi bisa dipilih, dan tautannya bisa dibagikan, misalnya `#/donasi?untuk=ops`. Setiap program punya tombol "Donasi untuk program ini".
- Tulis kabar lewat **Beranda → Tulis kabar**, atau dari halaman program supaya langsung terkait ke program itu. Setiap kabar bisa berisi hingga 12 foto, dan foto pertama menjadi sampul.
- Dashboard keuangan ada di menu **Laporan**.

## Program & kegiatan

1. Buka menu **Program**, lalu pilih **Buat program**. Contoh siap pakai tersedia (santunan anak yatim, qurban, bantuan bencana).
2. Isi nama, target, periode, dan **rencana alokasi**, misalnya: uang santunan Rp 15 juta, bingkisan Rp 3 juta, konsumsi Rp 1,5 juta.
3. Catat donasi masuk ke program itu, lalu catat pengeluaran dengan memilih **alokasinya**. Halaman program menampilkan anggaran dibanding realisasi tiap alokasi.
4. Setelah kegiatan selesai, pilih **Tutup program** dan tentukan pos tujuan sisa dana, misalnya Operasional. Aplikasi membuat transaksi pindah dana per akun sampai saldo program menjadi Rp 0. Kalau saldo program di suatu akun minus, kekurangannya ditutup dari pos tujuan. Program yang sudah ditutup bisa dibuka kembali bila perlu koreksi.

Program tidak bisa ditutup selama masih ada pengeluaran yang menunggu persetujuan ketua.

## Pembaruan database

Struktur database diperbarui **otomatis** saat aplikasi diakses setelah update (misalnya setelah `git pull` lalu `docker compose up -d --build`). Data lama tetap utuh. Tetap disarankan **mencadangkan database** sebelum memperbarui (lihat perintah backup di atas).

## Peran pengguna

| Peran | Bisa |
|---|---|
| Publik (tanpa login) | Melihat laporan, bukti, dan mengunduh PDF/Excel (jika laporan publik aktif) |
| Ketua | Semua yang publik bisa, plus menyetujui/menolak pengeluaran dan melihat log |
| Bendahara | Mencatat/mengubah/menghapus transaksi, mengelola akun kas, pengaturan, dan pengguna |

## Struktur folder

```
Dockerfile, docker-compose.yml, docker-compose.dev.yml, docker/   setup Docker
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

## Menjalankan dengan Docker (disarankan)

Kebutuhan: Docker dan Docker Compose v2.

```bash
git clone https://github.com/fahripmgz/humapps.git
cd humapps
cp .env.example .env          # lalu ganti DB_PASS dan DB_ROOT_PASS
docker compose up -d --build
```

Buka **http://localhost:8082**. Halaman **Siapkan aplikasi** muncul untuk membuat akun bendahara pertama.

Yang terjadi saat `docker compose up`:
- **db** (MySQL 8.4): saat pertama kali dibuat, database dibentuk dan `database/schema.sql` di-import otomatis.
- **app** (PHP 8.3 + Apache): frontend Vue di-build di dalam image, jadi Node.js tidak perlu terpasang di komputer Anda.
- Port bisa diubah di `.env`: `APP_PORT` (aplikasi, default 8082), `PMA_PORT` (phpMyAdmin, default 8083), dan `DB_HOST_PORT` (MySQL, default 3308, hanya bisa diakses dari komputer itu sendiri).
- Data tersimpan di dua volume: `db-data` (database) dan `bukti` (foto/nota). Keduanya tetap aman saat container dihapus atau di-rebuild.

Perintah yang sering dipakai:

```bash
docker compose logs -f app                  # lihat log
docker compose up -d --build                # perbarui setelah git pull
docker compose --profile tools up -d        # tambah phpMyAdmin di http://localhost:8083
docker compose down                         # hentikan (data tetap ada)

# Cadangkan database dan foto
docker compose exec db sh -c 'mysqldump -u root -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' > backup.sql
docker compose cp app:/var/www/storage/bukti ./backup-bukti

# Pulihkan database
docker compose exec -T db sh -c 'mysql -u root -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE"' < backup.sql
```

> `docker compose down -v` **menghapus volume**, termasuk seluruh data dan foto. Jangan pakai `-v` kecuali memang ingin mulai dari nol.

**Mode pengembangan** (kode API terbaca langsung tanpa rebuild, frontend dengan hot reload di http://localhost:5173):

```bash
docker compose -f docker-compose.yml -f docker-compose.dev.yml up --build
```

**Di server / VPS:** jalankan di belakang reverse proxy yang menyediakan HTTPS, misalnya Nginx, Caddy, Traefik, atau Nginx Proxy Manager, lalu arahkan ke port `APP_PORT`. Aplikasi membaca header `X-Forwarded-Proto` sehingga cookie login otomatis diberi tanda `Secure`.

Konfigurasi dibaca dari environment variable (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `UPLOAD_DIR`, `MAX_UPLOAD_MB`, `ALLOWED_ORIGINS`, `TZ`) bila `api/config.php` tidak ada.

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
| POST | `/api/pos` (buat program + `alokasi[]`) | bendahara |
| PUT/DELETE | `/api/pos/{kode}` (ubah / hapus program tanpa transaksi) | bendahara |
| POST | `/api/pos/{kode}/tutup` (`tujuan`, `catatan`), `/api/pos/{kode}/buka` | bendahara |
| GET | `/api/log` | bendahara, ketua |
| POST | `/api/kegiatan`, `/api/kegiatan/{id}` (multipart `foto[]`, `hapus_foto[]`, `urutan_foto[]`) | bendahara |
| DELETE | `/api/kegiatan/{id}` | bendahara |
| GET | `/api/foto/{id}` | publik (kabar terbit) / bendahara |
| GET | `/api/logo`, `/api/qris` (`?unduh=1` untuk mengunduh) | publik |
| POST / DELETE | `/api/logo`, `/api/qris` | bendahara |
| POST | `/api/password` | login |

Setiap permintaan yang mengubah data wajib membawa header `X-Requested-With: XMLHttpRequest`, sebagai perlindungan CSRF sederhana. Sesi login memakai cookie `HttpOnly` dan `SameSite=Lax`.

## Catatan keamanan

- Kata sandi disimpan dengan `password_hash` (bcrypt). Login dibatasi 5 percobaan gagal per 5 menit per sesi.
- File bukti diperiksa jenis aslinya (JPG/PNG/WEBP/GIF/PDF), diberi nama acak, dan disajikan lewat API.
- Nama akun bank tampil di laporan publik. Cukup tulis nama bank, tanpa nomor rekening lengkap.
