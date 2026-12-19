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

function settings(): array
{
    $out = ['nama' => '', 'target' => 0, 'persetujuan' => false, 'batas' => 0, 'publik' => true];
    foreach (q('SELECT k, v FROM pengaturan')->fetchAll() as $r) {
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
