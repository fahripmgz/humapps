<?php
declare(strict_types=1);

require __DIR__ . '/src/core.php';
require __DIR__ . '/src/handlers.php';

// Router untuk server bawaan PHP (php -S): sajikan file nyata apa adanya
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)) && basename(__FILE__) !== basename($_SERVER['REQUEST_URI'])) {
    return false;
}

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

try {
    date_default_timezone_set(config()['timezone'] ?? 'Asia/Jakarta');

    // CORS hanya untuk alamat pengembangan yang didaftarkan di config.php
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin && in_array($origin, config()['allowed_origins'] ?? [], true)) {
        header("Access-Control-Allow-Origin: $origin");
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Vary: Origin');
    }
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'OPTIONS') { http_response_code(204); exit; }

    // Ambil jalur setelah folder api, mis. /api/transaksi/5 -> /transaksi/5
    $uri  = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    $path = '/' . trim(substr($uri, strlen($base)), '/');
    $path = preg_replace('#^/index\.php#', '', $path) ?: '/';

    // Perlindungan CSRF sederhana: semua perubahan wajib lewat fetch dengan header ini
    if ($method !== 'GET' && ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
        throw new HttpError(403, 'Permintaan ditolak.');
    }

    pastikan_skema();
    start_session();
    if ($method === 'GET') session_write_close(); // pembacaan tidak mengunci sesi

    $routes = [
        ['GET',    '#^/me$#',                 fn() => h_me()],
        ['POST',   '#^/setup$#',              fn() => h_setup()],
        ['POST',   '#^/login$#',              fn() => h_login()],
        ['POST',   '#^/logout$#',             fn() => h_logout()],
        ['POST',   '#^/password$#',           fn() => h_ganti_password()],
        ['GET',    '#^/data$#',               fn() => h_data()],
        ['POST',   '#^/akun$#',               fn() => h_akun_tambah()],
        ['PUT',    '#^/akun/(\d+)$#',         fn($id) => h_akun_ubah((int)$id)],
        ['DELETE', '#^/akun/(\d+)$#',         fn($id) => h_akun_hapus((int)$id)],
        ['POST',   '#^/transaksi$#',          fn() => h_trx_simpan()],
        ['POST',   '#^/transaksi/(\d+)$#',    fn($id) => h_trx_simpan((int)$id)],   // POST agar bisa kirim file
        ['DELETE', '#^/transaksi/(\d+)$#',    fn($id) => h_trx_hapus((int)$id)],
        ['GET',    '#^/bukti/(\d+)$#',        fn($id) => h_bukti_lihat((int)$id)],
        ['POST',   '#^/persetujuan/(\d+)$#',  fn($id) => h_putuskan((int)$id)],
        ['DELETE', '#^/persetujuan/(\d+)$#',  fn($id) => h_batal_putusan((int)$id)],
        ['PUT',    '#^/pengaturan$#',         fn() => h_pengaturan()],
        ['GET',    '#^/pengguna$#',           fn() => h_pengguna_list()],
        ['POST',   '#^/pengguna$#',           fn() => h_pengguna_tambah()],
        ['PUT',    '#^/pengguna/(\d+)$#',     fn($id) => h_pengguna_ubah((int)$id)],
        ['GET',    '#^/log$#',                fn() => h_log()],
        ['GET',    '#^/(logo|qris)$#',        fn($j) => h_gambar($j)],
        ['POST',   '#^/(logo|qris)$#',        fn($j) => h_gambar_unggah($j)],
        ['DELETE', '#^/(logo|qris)$#',        fn($j) => h_gambar_hapus($j)],
        ['POST',   '#^/kegiatan$#',           fn() => h_kegiatan_simpan()],
        ['POST',   '#^/kegiatan/(\d+)$#',     fn($id) => h_kegiatan_simpan((int)$id)],
        ['DELETE', '#^/kegiatan/(\d+)$#',     fn($id) => h_kegiatan_hapus((int)$id)],
        ['GET',    '#^/foto/(\d+)$#',         fn($id) => h_foto_lihat((int)$id)],
        ['POST',   '#^/pos$#',                fn() => h_pos_tambah()],
        ['PUT',    '#^/pos/([a-z0-9_-]{1,30})$#',        fn($k) => h_pos_ubah($k)],
        ['DELETE', '#^/pos/([a-z0-9_-]{1,30})$#',        fn($k) => h_pos_hapus($k)],
        ['POST',   '#^/pos/([a-z0-9_-]{1,30})/tutup$#',  fn($k) => h_pos_tutup($k)],
        ['POST',   '#^/pos/([a-z0-9_-]{1,30})/buka$#',   fn($k) => h_pos_buka($k)],
    ];

    $pathMatched = false;
    foreach ($routes as [$m, $re, $fn]) {
        if (!preg_match($re, $path, $mm)) continue;
        $pathMatched = true;
        if ($m !== $method) continue;
        $result = $fn(...array_slice($mm, 1));
        if ($result !== null) json_out($result);
        exit;
    }
    throw new HttpError($pathMatched ? 405 : 404, 'Alamat API tidak ditemukan.');
} catch (HttpError $e) {
    json_out(['error' => $e->getMessage()], $e->status);
} catch (Throwable $e) {
    error_log('[kas-donasi] ' . $e);
    json_out(['error' => 'Terjadi kesalahan di server.'], 500);
}
