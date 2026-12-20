<?php
declare(strict_types=1);

final class HttpError extends Exception
{
    public function __construct(public int $status, string $message)
    {
        parent::__construct($message);
    }
}

function config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $file = __DIR__ . '/../config.php';
        if (is_file($file)) {
            $cfg = require $file;
        } elseif (getenv('DB_HOST') !== false) {
            // Konfigurasi dari environment variable (Docker)
            $env = fn(string $k, $d = null) => ($v = getenv($k)) === false || $v === '' ? $d : $v;
            $cfg = [
                'db' => [
                    'host' => $env('DB_HOST'),
                    'port' => (int)$env('DB_PORT', 3306),
                    'name' => $env('DB_NAME', 'kas_donasi'),
                    'user' => $env('DB_USER', 'kas'),
                    'pass' => $env('DB_PASS', ''),
                ],
                'upload_dir'      => $env('UPLOAD_DIR', __DIR__ . '/../storage/bukti'),
                'max_upload_mb'   => (int)$env('MAX_UPLOAD_MB', 10),
                'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string)$env('ALLOWED_ORIGINS', ''))))),
                'timezone'        => $env('TZ', 'Asia/Jakarta'),
            ];
        } else {
            throw new HttpError(500, 'Konfigurasi belum ada. Salin config.example.php menjadi config.php, atau isi environment variable DB_HOST dan lainnya.');
        }
    }
    return $cfg;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config()['db'];
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'] ?? 3306, $c['name']);
        try {
            $pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            throw new HttpError(500, 'Tidak bisa terhubung ke database. Periksa config.php.');
        }
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function json_out($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
}

/** Isi body permintaan: JSON atau form (multipart). */
function input(): array
{
    static $data = null;
    if ($data !== null) return $data;
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($type, 'application/json')) {
        $data = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
    } else {
        $data = $_POST;
    }
    return $data;
}

function str_in(string $key, int $max = 255, bool $required = false): ?string
{
    $v = input()[$key] ?? null;
    $v = is_string($v) ? trim($v) : (is_numeric($v) ? (string)$v : null);
    if ($v === '' ) $v = null;
    if ($required && $v === null) throw new HttpError(422, "Kolom $key wajib diisi.");
    if ($v !== null && mb_strlen($v) > $max) throw new HttpError(422, "Kolom $key terlalu panjang.");
    return $v;
}

function int_in(string $key, bool $required = false): ?int
{
    $v = input()[$key] ?? null;
    if ($v === null || $v === '') {
        if ($required) throw new HttpError(422, "Kolom $key wajib diisi.");
        return null;
    }
    $digits = preg_replace('/[^\d]/', '', (string)$v);
    if ($digits === '') throw new HttpError(422, "Kolom $key harus angka.");
    return (int)$digits;
}

function enum_in(string $key, array $allowed, bool $required = true): ?string
{
    $v = str_in($key, 20, $required);
    if ($v !== null && !in_array($v, $allowed, true)) throw new HttpError(422, "Nilai $key tidak valid.");
    return $v;
}

/* ---------------- Migrasi skema otomatis ---------------- */

const DB_VERSI = 3;

function kolom_ada(string $tabel, string $kolom): bool
{
    return (bool)q('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$tabel, $kolom])->fetchColumn();
}

function fk_ada(string $tabel, string $nama): bool
{
    return (bool)q('SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = "FOREIGN KEY"', [$tabel, $nama])->fetchColumn();
}

/**
 * Menaikkan struktur database lama ke versi terbaru secara otomatis.
 * Aman dijalankan berulang; dikunci agar dua permintaan tidak bermigrasi bersamaan.
 */
function pastikan_skema(): void
{
    try {
        $v = (int)(q("SELECT v FROM pengaturan WHERE k = 'db_versi'")->fetchColumn() ?: 1);
    } catch (PDOException $e) {
        throw new HttpError(500, 'Tabel database belum ada. Import database/schema.sql terlebih dahulu.');
    }
    if ($v >= DB_VERSI) return;
    if (!(int)q("SELECT GET_LOCK('kas_migrasi', 30)")->fetchColumn()) throw new HttpError(503, 'Database sedang diperbarui, coba lagi sebentar.');
    try {
        $v = (int)(q("SELECT v FROM pengaturan WHERE k = 'db_versi'")->fetchColumn() ?: 1);
        if ($v < 2) migrasi_v2();
        if ($v < 3) migrasi_v3();
    } finally {
        q("SELECT RELEASE_LOCK('kas_migrasi')");
    }
}

/** v2: pos dana dinamis (program/kegiatan) dan rencana alokasi. */
function migrasi_v2(): void
{
    $pdo = db();
    $pdo->exec("CREATE TABLE IF NOT EXISTS pos (
        kode        VARCHAR(30) PRIMARY KEY,
        nama        VARCHAR(100) NOT NULL,
        jenis       ENUM('tetap','kegiatan') NOT NULL DEFAULT 'kegiatan',
        deskripsi   VARCHAR(500) NULL,
        target      BIGINT UNSIGNED NOT NULL DEFAULT 0,
        mulai       DATE NULL,
        selesai     DATE NULL,
        warna       VARCHAR(7) NULL,
        status      ENUM('aktif','ditutup') NOT NULL DEFAULT 'aktif',
        ditutup_pada DATETIME NULL,
        ditutup_oleh INT UNSIGNED NULL,
        catatan_tutup VARCHAR(500) NULL,
        urut        INT NOT NULL DEFAULT 0,
        dibuat      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $target = (int)(q("SELECT v FROM pengaturan WHERE k = 'target'")->fetchColumn() ?: 0);
    q("INSERT IGNORE INTO pos (kode, nama, jenis, deskripsi, target, warna, urut) VALUES
        ('ops', 'Operasional', 'tetap', 'Listrik, air, kebersihan, honor petugas, dan kegiatan rutin', 0, '#0d7680', 1),
        ('bang', 'Pembangunan', 'tetap', 'Pembangunan dan renovasi gedung', ?, '#a3123f', 2)", [$target]);
    $pdo->exec("CREATE TABLE IF NOT EXISTS alokasi (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        pos_kode    VARCHAR(30) NOT NULL,
        nama        VARCHAR(100) NOT NULL,
        jumlah      BIGINT UNSIGNED NOT NULL DEFAULT 0,
        keterangan  VARCHAR(300) NULL,
        urut        INT NOT NULL DEFAULT 0,
        KEY idx_pos (pos_kode),
        CONSTRAINT fk_alokasi_pos FOREIGN KEY (pos_kode) REFERENCES pos(kode) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    // Kolom pos di transaksi: dari ENUM tetap menjadi kode pos dinamis
    $pdo->exec("ALTER TABLE transaksi MODIFY pos VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
                                       MODIFY pos_ke VARCHAR(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL");
    if (!kolom_ada('transaksi', 'alokasi_id')) $pdo->exec('ALTER TABLE transaksi ADD COLUMN alokasi_id INT UNSIGNED NULL AFTER kategori');
    if (!fk_ada('transaksi', 'fk_trx_pos'))     $pdo->exec('ALTER TABLE transaksi ADD CONSTRAINT fk_trx_pos FOREIGN KEY (pos) REFERENCES pos(kode)');
    if (!fk_ada('transaksi', 'fk_trx_pos_ke'))  $pdo->exec('ALTER TABLE transaksi ADD CONSTRAINT fk_trx_pos_ke FOREIGN KEY (pos_ke) REFERENCES pos(kode)');
    if (!fk_ada('transaksi', 'fk_trx_alokasi')) $pdo->exec('ALTER TABLE transaksi ADD CONSTRAINT fk_trx_alokasi FOREIGN KEY (alokasi_id) REFERENCES alokasi(id) ON DELETE SET NULL');
    q("REPLACE INTO pengaturan (k, v) VALUES ('db_versi', '2')");
}

/** v3: kabar kegiatan (tulisan + foto) dan profil lembaga untuk halaman Beranda. */
function migrasi_v3(): void
{
    $pdo = db();
    $pdo->exec("CREATE TABLE IF NOT EXISTS kegiatan (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        judul       VARCHAR(150) NOT NULL,
        tanggal     DATE NOT NULL,
        pos_kode    VARCHAR(30) NULL,
        ringkasan   VARCHAR(300) NULL,
        isi         TEXT NULL,
        status      ENUM('terbit','draf') NOT NULL DEFAULT 'terbit',
        dibuat_oleh INT UNSIGNED NULL,
        dibuat      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        diubah      DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
        KEY idx_tanggal (tanggal),
        CONSTRAINT fk_kegiatan_pos FOREIGN KEY (pos_kode) REFERENCES pos(kode) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS kegiatan_foto (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        kegiatan_id INT UNSIGNED NOT NULL,
        file        VARCHAR(100) NOT NULL,
        mime        VARCHAR(50) NOT NULL,
        ukuran      INT UNSIGNED NOT NULL DEFAULT 0,
        urut        INT NOT NULL DEFAULT 0,
        KEY idx_kegiatan (kegiatan_id),
        CONSTRAINT fk_foto_kegiatan FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    q("INSERT IGNORE INTO pengaturan (k, v) VALUES ('tagline', ''), ('alamat', ''), ('kontak', ''), ('info_donasi', '')");
    q("REPLACE INTO pengaturan (k, v) VALUES ('db_versi', '3')");
}

function settings(): array
{
    $out = ['nama' => '', 'target' => 0, 'persetujuan' => false, 'batas' => 0, 'publik' => true,
            'tagline' => '', 'alamat' => '', 'kontak' => '', 'info_donasi' => '', 'logo' => '', 'qris' => ''];
    foreach (q('SELECT k, v FROM pengaturan')->fetchAll() as $r) {
        if ($r['k'] === 'db_versi') continue;
        $out[$r['k']] = $r['v'];
    }
    $out['target']      = (int)$out['target'];
    $out['batas']       = (int)$out['batas'];
    $out['persetujuan'] = (bool)(int)$out['persetujuan'];
    $out['publik']      = (bool)(int)$out['publik'];
    return $out;
}

function catat_log(string $aksi, ?int $refId = null, $detail = null): void
{
    q('INSERT INTO log_aktivitas (pengguna_id, aksi, ref_id, detail) VALUES (?,?,?,?)', [
        current_user()['id'] ?? null, $aksi, $refId,
        $detail === null ? null : (is_string($detail) ? $detail : json_encode($detail, JSON_UNESCAPED_UNICODE)),
    ]);
}

/* ---------------- Sesi & login ---------------- */

function start_session(): void
{
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('KASDONASI');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $u = q('SELECT id, nama, username, peran FROM pengguna WHERE id = ? AND aktif = 1', [$_SESSION['uid']])->fetch();
            $user = $u ?: null;
            if ($user) $user['id'] = (int)$user['id'];
        }
    }
    return $user;
}

function require_role(string ...$roles): array
{
    $u = current_user();
    if (!$u) throw new HttpError(401, 'Silakan masuk terlebih dahulu.');
    if ($roles && !in_array($u['peran'], $roles, true)) throw new HttpError(403, 'Anda tidak punya akses untuk tindakan ini.');
    return $u;
}

/** Pembacaan data: terbuka untuk publik jika pengaturan publik aktif. */
function require_read(): void
{
    if (!settings()['publik'] && !current_user()) throw new HttpError(401, 'Laporan ini hanya untuk pengurus. Silakan masuk.');
}
