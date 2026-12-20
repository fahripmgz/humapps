<?php
declare(strict_types=1);

const JENIS = ['masuk', 'keluar', 'pindah'];
const MIME_BUKTI = [
    'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'application/pdf' => 'pdf',
];

/* ---------------- Sesi ---------------- */

function h_me(): array
{
    $perluSetup = (int)q('SELECT COUNT(*) FROM pengguna')->fetchColumn() === 0;
    return ['user' => current_user(), 'perlu_setup' => $perluSetup];
}

function h_setup(): array
{
    if ((int)q('SELECT COUNT(*) FROM pengguna')->fetchColumn() > 0) {
        throw new HttpError(403, 'Aplikasi sudah disiapkan.');
    }
    $nama = str_in('nama', 100, true);
    $username = strtolower(str_in('username', 50, true));
    $pass = (string)(input()['password'] ?? '');
    validasi_username($username);
    validasi_password($pass);
    q('INSERT INTO pengguna (nama, username, password_hash, peran) VALUES (?,?,?,?)',
        [$nama, $username, password_hash($pass, PASSWORD_DEFAULT), 'bendahara']);
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)db()->lastInsertId();
    catat_log('setup', $_SESSION['uid']);
    return h_me();
}

function h_login(): array
{
    $username = strtolower(str_in('username', 50, true));
    $pass = (string)(input()['password'] ?? '');
    $_SESSION['gagal'] = $_SESSION['gagal'] ?? 0;
    if ($_SESSION['gagal'] >= 5 && (time() - ($_SESSION['gagal_t'] ?? 0)) < 300) {
        throw new HttpError(429, 'Terlalu banyak percobaan. Coba lagi 5 menit lagi.');
    }
    $u = q('SELECT id, password_hash, aktif FROM pengguna WHERE username = ?', [$username])->fetch();
    if (!$u || !$u['aktif'] || !password_verify($pass, $u['password_hash'])) {
        $_SESSION['gagal']++;
        $_SESSION['gagal_t'] = time();
        usleep(400000);
        throw new HttpError(401, 'Username atau kata sandi salah.');
    }
    session_regenerate_id(true);
    $_SESSION = ['uid' => (int)$u['id']];
    return h_me();
}

function h_logout(): array
{
    $_SESSION = [];
    session_destroy();
    return ['ok' => true];
}

function h_ganti_password(): array
{
    $u = require_role();
    $lama = (string)(input()['lama'] ?? '');
    $baru = (string)(input()['baru'] ?? '');
    $hash = q('SELECT password_hash FROM pengguna WHERE id = ?', [$u['id']])->fetchColumn();
    if (!password_verify($lama, $hash)) throw new HttpError(422, 'Kata sandi lama salah.');
    validasi_password($baru);
    q('UPDATE pengguna SET password_hash = ? WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $u['id']]);
    catat_log('ganti_password', $u['id']);
    return ['ok' => true];
}

function validasi_username(string $u): void
{
    if (!preg_match('/^[a-z0-9._-]{3,50}$/', $u)) {
        throw new HttpError(422, 'Username 3–50 karakter: huruf kecil, angka, titik, garis bawah atau strip.');
    }
}

function validasi_password(string $p): void
{
    if (strlen($p) < 8) throw new HttpError(422, 'Kata sandi minimal 8 karakter.');
}

/* ---------------- Data laporan ---------------- */

function status_trx(array $t): string
{
    if (!(int)$t['perlu_persetujuan']) return 'ok';
    if ($t['apv_status'] === null || (int)$t['apv_jumlah'] !== (int)$t['jumlah']) return 'menunggu';
    return $t['apv_status'];
}

function h_data(): array
{
    require_read();
    $akun = q('SELECT id, nama, jenis FROM akun ORDER BY urut, id')->fetchAll();
    $rows = q('SELECT t.*, p.status AS apv_status, p.jumlah AS apv_jumlah, p.catatan AS apv_catatan,
                      p.dibuat AS apv_at, u.nama AS apv_oleh
               FROM transaksi t
               LEFT JOIN persetujuan p ON p.transaksi_id = t.id
               LEFT JOIN pengguna u ON u.id = p.oleh
               ORDER BY t.tgl DESC, t.id DESC')->fetchAll();
    $bukti = [];
    foreach (q('SELECT id, transaksi_id, mime FROM bukti ORDER BY id')->fetchAll() as $b) {
        $bukti[(int)$b['transaksi_id']][] = ['id' => (int)$b['id'], 'tipe' => $b['mime'] === 'application/pdf' ? 'pdf' : 'img'];
    }
    $trx = array_map(function ($t) use ($bukti) {
        $id = (int)$t['id'];
        return [
            'id'       => $id,
            'tgl'      => $t['tgl'],
            'jenis'    => $t['jenis'],
            'pos'      => $t['pos'],
            'akun'     => (int)$t['akun_id'],
            'posKe'    => $t['pos_ke'],
            'akunKe'   => $t['akun_ke_id'] === null ? null : (int)$t['akun_ke_id'],
            'kategori' => $t['kategori'],
            'alokasi'  => $t['alokasi_id'] === null ? null : (int)$t['alokasi_id'],
            'jumlah'   => (int)$t['jumlah'],
            'ket'      => $t['ket'],
            'perlu'    => (bool)(int)$t['perlu_persetujuan'],
            'status'   => status_trx($t),
            'apv'      => $t['apv_status'] === null ? null : [
                'status' => $t['apv_status'], 'jumlah' => (int)$t['apv_jumlah'],
                'oleh' => $t['apv_oleh'], 'at' => $t['apv_at'], 'catatan' => $t['apv_catatan'],
            ],
            'bukti'    => $bukti[$id] ?? [],
        ];
    }, $rows);
    foreach ($akun as &$a) $a['id'] = (int)$a['id'];
    return ['pengaturan' => settings(), 'akun' => $akun, 'pos' => daftar_pos(), 'kegiatan' => daftar_kegiatan(), 'transaksi' => $trx];
}

/* ---------------- Akun kas ---------------- */

function h_akun_tambah(): array
{
    require_role('bendahara');
    $nama = str_in('nama', 100, true);
    $jenis = enum_in('jenis', ['tunai', 'bank']);
    $urut = (int)q('SELECT COALESCE(MAX(urut),0)+1 FROM akun')->fetchColumn();
    q('INSERT INTO akun (nama, jenis, urut) VALUES (?,?,?)', [$nama, $jenis, $urut]);
    $id = (int)db()->lastInsertId();
    catat_log('akun_tambah', $id, $nama);
    return ['id' => $id];
}

function h_akun_ubah(int $id): array
{
    require_role('bendahara');
    $nama = str_in('nama', 100, true);
    $jenis = enum_in('jenis', ['tunai', 'bank']);
    q('UPDATE akun SET nama = ?, jenis = ? WHERE id = ?', [$nama, $jenis, $id]);
    catat_log('akun_ubah', $id, $nama);
    return ['ok' => true];
}

function h_akun_hapus(int $id): array
{
    require_role('bendahara');
    $dipakai = (int)q('SELECT COUNT(*) FROM transaksi WHERE akun_id = ? OR akun_ke_id = ?', [$id, $id])->fetchColumn();
    if ($dipakai) throw new HttpError(409, 'Akun ini sudah dipakai di transaksi, jadi tidak bisa dihapus.');
    q('DELETE FROM akun WHERE id = ?', [$id]);
    catat_log('akun_hapus', $id);
    return ['ok' => true];
}

/* ---------------- Transaksi ---------------- */

function h_trx_simpan(?int $id = null): array
{
    $u = require_role('bendahara');
    $lama = null;
    if ($id !== null) {
        $lama = q('SELECT * FROM transaksi WHERE id = ?', [$id])->fetch();
        if (!$lama) throw new HttpError(404, 'Transaksi tidak ditemukan.');
    }
    $tgl = str_in('tgl', 10, true);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) || !checkdate((int)substr($tgl, 5, 2), (int)substr($tgl, 8, 2), (int)substr($tgl, 0, 4))) {
        throw new HttpError(422, 'Tanggal tidak valid.');
    }
    if ($tgl > date('Y-m-d')) throw new HttpError(422, 'Tanggal transaksi tidak boleh melewati hari ini.');
    $jenis = enum_in('jenis', JENIS);
    $pos = str_in('pos', 30, true);
    pos_aktif($pos);
    if ($lama) { pos_aktif($lama['pos']); if ($lama['pos_ke']) pos_aktif($lama['pos_ke']); }
    $akunId = int_in('akun', true);
    $jumlah = int_in('jumlah', true);
    if ($jumlah <= 0) throw new HttpError(422, 'Jumlah harus lebih dari 0.');
    $ket = str_in('ket', 500);
    $kategori = null; $posKe = null; $akunKe = null; $alokasiId = null;
    if ($jenis === 'pindah') {
        $posKe = str_in('posKe', 30, true);
        pos_aktif($posKe);
        $akunKe = int_in('akunKe', true);
        if ($posKe === $pos && $akunKe === $akunId) throw new HttpError(422, 'Asal dan tujuan tidak boleh sama.');
    } else {
        $kategori = str_in('kategori', 100) ?? 'Lainnya';
        if ($jenis === 'keluar' && ($alokasiId = int_in('alokasi')) !== null) {
            if (!q('SELECT 1 FROM alokasi WHERE id = ? AND pos_kode = ?', [$alokasiId, $pos])->fetchColumn()) throw new HttpError(422, 'Alokasi tidak sesuai dengan pos dana yang dipilih.');
        }
    }
    foreach (array_filter([$akunId, $akunKe]) as $a) {
        if (!q('SELECT 1 FROM akun WHERE id = ?', [$a])->fetchColumn()) throw new HttpError(422, 'Akun tidak ditemukan.');
    }
    $s = settings();
    $perlu = $jenis === 'keluar' && (
        ($s['persetujuan'] && $jumlah >= $s['batas']) || ($lama && (int)$lama['perlu_persetujuan'])
    );

    $files = cek_upload();
    $pdo = db();
    $pdo->beginTransaction();
    $tersimpan = [];
    try {
        if ($id === null) {
            q('INSERT INTO transaksi (tgl, jenis, pos, akun_id, pos_ke, akun_ke_id, kategori, alokasi_id, jumlah, ket, perlu_persetujuan, dibuat_oleh)
               VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                [$tgl, $jenis, $pos, $akunId, $posKe, $akunKe, $kategori, $alokasiId, $jumlah, $ket, (int)$perlu, $u['id']]);
            $id = (int)$pdo->lastInsertId();
            catat_log('trx_tambah', $id, compact('tgl', 'jenis', 'pos', 'jumlah', 'kategori', 'ket'));
        } else {
            q('UPDATE transaksi SET tgl=?, jenis=?, pos=?, akun_id=?, pos_ke=?, akun_ke_id=?, kategori=?, alokasi_id=?, jumlah=?, ket=?, perlu_persetujuan=? WHERE id=?',
                [$tgl, $jenis, $pos, $akunId, $posKe, $akunKe, $kategori, $alokasiId, $jumlah, $ket, (int)$perlu, $id]);
            catat_log('trx_ubah', $id, ['sebelum' => ['tgl' => $lama['tgl'], 'jumlah' => (int)$lama['jumlah'], 'ket' => $lama['ket']],
                'sesudah' => compact('tgl', 'jenis', 'pos', 'jumlah', 'kategori', 'ket')]);
        }
        // Lepas bukti yang dihapus dari form
        $hapus = input()['hapus_bukti'] ?? [];
        $hapus = is_array($hapus) ? array_map('intval', $hapus) : [];
        foreach ($hapus as $bid) {
            $b = q('SELECT file FROM bukti WHERE id = ? AND transaksi_id = ?', [$bid, $id])->fetch();
            if ($b) {
                q('DELETE FROM bukti WHERE id = ?', [$bid]);
                @unlink(upload_dir() . '/' . $b['file']);
            }
        }
        foreach ($files as $f) {
            $nama = simpan_file($f);
            $tersimpan[] = $nama['file'];
            q('INSERT INTO bukti (transaksi_id, file, mime, ukuran, nama_asli) VALUES (?,?,?,?,?)',
                [$id, $nama['file'], $nama['mime'], $nama['ukuran'], mb_substr($f['name'], 0, 255)]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        foreach ($tersimpan as $f) @unlink(upload_dir() . '/' . $f);
        throw $e;
    }
    return ['id' => $id, 'perlu' => $perlu];
}

function h_trx_hapus(int $id): array
{
    require_role('bendahara');
    $t = q('SELECT tgl, jumlah, ket, pos, pos_ke FROM transaksi WHERE id = ?', [$id])->fetch();
    if (!$t) throw new HttpError(404, 'Transaksi tidak ditemukan.');
    pos_aktif($t['pos']);
    if ($t['pos_ke']) pos_aktif($t['pos_ke']);
    unset($t['pos'], $t['pos_ke']);
    $files = q('SELECT file FROM bukti WHERE transaksi_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
    q('DELETE FROM transaksi WHERE id = ?', [$id]);
    foreach ($files as $f) @unlink(upload_dir() . '/' . $f);
    catat_log('trx_hapus', $id, $t);
    return ['ok' => true];
}

/* ---------------- Bukti (foto / PDF) ---------------- */

function upload_dir(): string
{
    $dir = config()['upload_dir'];
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) throw new HttpError(500, 'Folder upload tidak bisa dibuat.');
    return rtrim($dir, '/');
}

/** Ambil dan periksa file dari $_FILES[$field] (boleh banyak). $hanyaFoto menolak PDF. */
function cek_upload(string $field = 'bukti', bool $hanyaFoto = false, int $maks = 10): array
{
    if (empty($_FILES[$field])) return [];
    $F = $_FILES[$field];
    $n = is_array($F['name']) ? count($F['name']) : 1;
    $max = (int)(config()['max_upload_mb'] ?? 10) * 1024 * 1024;
    $out = [];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    for ($i = 0; $i < $n; $i++) {
        $f = [
            'name' => is_array($F['name']) ? $F['name'][$i] : $F['name'],
            'tmp'  => is_array($F['tmp_name']) ? $F['tmp_name'][$i] : $F['tmp_name'],
            'err'  => is_array($F['error']) ? $F['error'][$i] : $F['error'],
            'size' => is_array($F['size']) ? $F['size'][$i] : $F['size'],
        ];
        if ($f['err'] === UPLOAD_ERR_NO_FILE) continue;
        if ($f['err'] !== UPLOAD_ERR_OK) throw new HttpError(422, 'Gagal mengunggah ' . $f['name'] . '. Mungkin ukurannya terlalu besar.');
        if ($f['size'] > $max) throw new HttpError(422, $f['name'] . ' melebihi batas ' . ($max / 1048576) . ' MB.');
        $mime = $finfo->file($f['tmp']);
        if (!isset(MIME_BUKTI[$mime]) || ($hanyaFoto && $mime === 'application/pdf')) {
            throw new HttpError(422, $f['name'] . ($hanyaFoto ? ' bukan foto (JPG/PNG/WEBP).' : ' bukan foto (JPG/PNG/WEBP) atau PDF.'));
        }
        $f['mime'] = $mime;
        $out[] = $f;
    }
    if (count($out) > $maks) throw new HttpError(422, "Maksimal $maks file sekali simpan.");
    return $out;
}

/** Simpan file; foto besar diperkecil ke sisi terpanjang 1600 px jika GD tersedia. */
function simpan_file(array $f): array
{
    $dir = upload_dir();
    $mime = $f['mime'];
    $base = bin2hex(random_bytes(12));
    if (in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) && function_exists('imagecreatefromstring')) {
        $img = @imagecreatefromstring((string)file_get_contents($f['tmp']));
        if ($img) {
            if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
                $o = @exif_read_data($f['tmp'])['Orientation'] ?? 1;
                $img = match ((int)$o) { 3 => imagerotate($img, 180, 0), 6 => imagerotate($img, -90, 0), 8 => imagerotate($img, 90, 0), default => $img };
            }
            $w = imagesx($img); $h = imagesy($img);
            $s = min(1, 1600 / max($w, $h));
            if ($s < 1 || $mime !== 'image/png') {
                $nw = (int)round($w * $s); $nh = (int)round($h * $s);
                $dst = imagecreatetruecolor($nw, $nh);
                imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
                imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                $file = $base . '.jpg';
                imagejpeg($dst, "$dir/$file", 82);
                return ['file' => $file, 'mime' => 'image/jpeg', 'ukuran' => (int)filesize("$dir/$file")];
            }
        }
    }
    $file = $base . '.' . MIME_BUKTI[$mime];
    if (!move_uploaded_file($f['tmp'], "$dir/$file") && !copy($f['tmp'], "$dir/$file")) {
        throw new HttpError(500, 'File tidak bisa disimpan.');
    }
    return ['file' => $file, 'mime' => $mime, 'ukuran' => (int)filesize("$dir/$file")];
}

function h_bukti_lihat(int $id): void
{
    require_read();
    $b = q('SELECT file, mime FROM bukti WHERE id = ?', [$id])->fetch();
    $path = $b ? upload_dir() . '/' . basename($b['file']) : null;
    if (!$path || !is_file($path)) throw new HttpError(404, 'Bukti tidak ditemukan.');
    header('Content-Type: ' . $b['mime']);
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=86400');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: inline; filename="bukti-' . $id . '.' . (MIME_BUKTI[$b['mime']] ?? 'bin') . '"');
    readfile($path);
}

/* ---------------- Persetujuan ---------------- */

function h_putuskan(int $trxId): array
{
    $u = require_role('ketua');
    $status = enum_in('status', ['setuju', 'tolak']);
    $catatan = str_in('catatan', 500);
    $t = q('SELECT jumlah, perlu_persetujuan FROM transaksi WHERE id = ?', [$trxId])->fetch();
    if (!$t) throw new HttpError(404, 'Transaksi tidak ditemukan.');
    if (!(int)$t['perlu_persetujuan']) throw new HttpError(422, 'Transaksi ini tidak memerlukan persetujuan.');
    q('REPLACE INTO persetujuan (transaksi_id, status, jumlah, catatan, oleh) VALUES (?,?,?,?,?)',
        [$trxId, $status, $t['jumlah'], $catatan, $u['id']]);
    catat_log('persetujuan_' . $status, $trxId, $catatan);
    return ['ok' => true];
}

function h_batal_putusan(int $trxId): array
{
    require_role('ketua');
    q('DELETE FROM persetujuan WHERE transaksi_id = ?', [$trxId]);
    catat_log('persetujuan_batal', $trxId);
    return ['ok' => true];
}

/* ---------------- Pengaturan & pengguna ---------------- */

function h_pengaturan(): array
{
    require_role('bendahara');
    $in = input();
    $nilai = [
        'nama'        => str_in('nama', 150) ?? '',
        'tagline'     => str_in('tagline', 200) ?? '',
        'alamat'      => str_in('alamat', 300) ?? '',
        'kontak'      => str_in('kontak', 30) ?? '',
        'info_donasi' => str_in('info_donasi', 2000) ?? '',
        'persetujuan' => !empty($in['persetujuan']) && $in['persetujuan'] !== 'false' ? '1' : '0',
        'batas'       => (string)(int_in('batas') ?? 0),
        'publik'      => !array_key_exists('publik', $in) || (!empty($in['publik']) && $in['publik'] !== 'false') ? '1' : '0',
    ];
    foreach ($nilai as $k => $v) q('REPLACE INTO pengaturan (k, v) VALUES (?,?)', [$k, $v]);
    catat_log('pengaturan', null, $nilai);
    return settings();
}

function h_pengguna_list(): array
{
    require_role('bendahara');
    return q('SELECT id, nama, username, peran, aktif, dibuat FROM pengguna ORDER BY id')->fetchAll();
}

function h_pengguna_tambah(): array
{
    require_role('bendahara');
    $nama = str_in('nama', 100, true);
    $username = strtolower(str_in('username', 50, true));
    $peran = enum_in('peran', ['bendahara', 'ketua']);
    $pass = (string)(input()['password'] ?? '');
    validasi_username($username);
    validasi_password($pass);
    if (q('SELECT 1 FROM pengguna WHERE username = ?', [$username])->fetchColumn()) throw new HttpError(409, 'Username sudah dipakai.');
    q('INSERT INTO pengguna (nama, username, password_hash, peran) VALUES (?,?,?,?)', [$nama, $username, password_hash($pass, PASSWORD_DEFAULT), $peran]);
    $id = (int)db()->lastInsertId();
    catat_log('pengguna_tambah', $id, "$username ($peran)");
    return ['id' => $id];
}

function h_pengguna_ubah(int $id): array
{
    $me = require_role('bendahara');
    $nama = str_in('nama', 100, true);
    $peran = enum_in('peran', ['bendahara', 'ketua']);
    $aktif = !empty(input()['aktif']) ? 1 : 0;
    if ($id === $me['id'] && (!$aktif || $peran !== 'bendahara')) throw new HttpError(422, 'Anda tidak bisa menonaktifkan atau menurunkan peran akun sendiri.');
    q('UPDATE pengguna SET nama = ?, peran = ?, aktif = ? WHERE id = ?', [$nama, $peran, $aktif, $id]);
    $pass = (string)(input()['password'] ?? '');
    if ($pass !== '') {
        validasi_password($pass);
        q('UPDATE pengguna SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
    }
    catat_log('pengguna_ubah', $id, compact('nama', 'peran', 'aktif'));
    return ['ok' => true];
}

function h_log(): array
{
    require_role('bendahara', 'ketua');
    return q('SELECT l.id, l.aksi, l.ref_id, l.detail, l.dibuat, u.nama AS oleh
              FROM log_aktivitas l LEFT JOIN pengguna u ON u.id = l.pengguna_id
              ORDER BY l.id DESC LIMIT 200')->fetchAll();
}

/* ---------------- Pos dana: tetap & program kegiatan ---------------- */

const WARNA_PROGRAM = ['#b45309', '#2563eb', '#4d7c0f', '#be185d', '#0f766e', '#7c2d12', '#4338ca', '#a16207'];

function pos_ambil(string $kode): array
{
    $p = q('SELECT * FROM pos WHERE kode = ?', [$kode])->fetch();
    if (!$p) throw new HttpError(422, 'Pos dana tidak ditemukan.');
    return $p;
}

/** Pastikan pos ada dan masih aktif (program yang sudah ditutup terkunci). */
function pos_aktif(string $kode): array
{
    $p = pos_ambil($kode);
    if ($p['status'] === 'ditutup') throw new HttpError(422, "Program \"{$p['nama']}\" sudah ditutup. Buka kembali programnya jika perlu mengubah transaksinya.");
    return $p;
}

function daftar_pos(): array
{
    $alok = [];
    foreach (q('SELECT id, pos_kode, nama, jumlah, keterangan FROM alokasi ORDER BY urut, id')->fetchAll() as $a) {
        $alok[$a['pos_kode']][] = ['id' => (int)$a['id'], 'nama' => $a['nama'], 'jumlah' => (int)$a['jumlah'], 'keterangan' => $a['keterangan']];
    }
    $out = [];
    foreach (q('SELECT p.*, u.nama AS ditutup_oleh_nama FROM pos p LEFT JOIN pengguna u ON u.id = p.ditutup_oleh ORDER BY (p.jenis = "tetap") DESC, p.urut, p.dibuat')->fetchAll() as $p) {
        $out[] = [
            'kode' => $p['kode'], 'nama' => $p['nama'], 'jenis' => $p['jenis'], 'deskripsi' => $p['deskripsi'],
            'target' => (int)$p['target'], 'mulai' => $p['mulai'], 'selesai' => $p['selesai'], 'warna' => $p['warna'],
            'status' => $p['status'], 'ditutupPada' => $p['ditutup_pada'], 'ditutupOleh' => $p['ditutup_oleh_nama'],
            'catatanTutup' => $p['catatan_tutup'], 'alokasi' => $alok[$p['kode']] ?? [],
        ];
    }
    return $out;
}

function tanggal_in(string $key): ?string
{
    $v = str_in($key, 10);
    if ($v === null) return null;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) || !checkdate((int)substr($v, 5, 2), (int)substr($v, 8, 2), (int)substr($v, 0, 4))) {
        throw new HttpError(422, 'Tanggal tidak valid.');
    }
    return $v;
}

/** Simpan daftar alokasi lengkap untuk satu pos: tambah, ubah, dan hapus yang tidak dikirim. */
function simpan_alokasi(string $kode, array $list): void
{
    $simpan = [];
    foreach (array_values($list) as $i => $a) {
        if (!is_array($a)) continue;
        $nama = trim((string)($a['nama'] ?? ''));
        if ($nama === '') continue;
        if (mb_strlen($nama) > 100) throw new HttpError(422, 'Nama alokasi terlalu panjang.');
        $jumlah = (int)preg_replace('/[^\d]/', '', (string)($a['jumlah'] ?? '0'));
        $ket = trim((string)($a['keterangan'] ?? '')) ?: null;
        if ($ket !== null && mb_strlen($ket) > 300) throw new HttpError(422, 'Keterangan alokasi terlalu panjang.');
        $id = isset($a['id']) && $a['id'] !== '' && $a['id'] !== null ? (int)$a['id'] : null;
        if ($id && q('SELECT 1 FROM alokasi WHERE id = ? AND pos_kode = ?', [$id, $kode])->fetchColumn()) {
            q('UPDATE alokasi SET nama = ?, jumlah = ?, keterangan = ?, urut = ? WHERE id = ?', [$nama, $jumlah, $ket, $i, $id]);
        } else {
            q('INSERT INTO alokasi (pos_kode, nama, jumlah, keterangan, urut) VALUES (?,?,?,?,?)', [$kode, $nama, $jumlah, $ket, $i]);
            $id = (int)db()->lastInsertId();
        }
        $simpan[] = $id;
    }
    // Alokasi yang dihapus: transaksi yang memakainya menjadi tanpa alokasi (FK ON DELETE SET NULL)
    $ada = q('SELECT id FROM alokasi WHERE pos_kode = ?', [$kode])->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ada as $id) if (!in_array((int)$id, $simpan, true)) q('DELETE FROM alokasi WHERE id = ?', [$id]);
}

function data_pos_in(bool $tetap): array
{
    $d = ['nama' => str_in('nama', 100, true), 'deskripsi' => str_in('deskripsi', 500), 'target' => int_in('target') ?? 0];
    if (!$tetap) {
        $d['mulai'] = tanggal_in('mulai');
        $d['selesai'] = tanggal_in('selesai');
        if ($d['mulai'] && $d['selesai'] && $d['selesai'] < $d['mulai']) throw new HttpError(422, 'Tanggal selesai tidak boleh sebelum tanggal mulai.');
    }
    return $d;
}

function h_pos_tambah(): array
{
    require_role('bendahara');
    $d = data_pos_in(false);
    $n = (int)q("SELECT COUNT(*) FROM pos WHERE jenis = 'kegiatan'")->fetchColumn();
    $kode = 'k' . base_convert((string)time(), 10, 36) . bin2hex(random_bytes(2));
    $pdo = db();
    $pdo->beginTransaction();
    try {
        q("INSERT INTO pos (kode, nama, jenis, deskripsi, target, mulai, selesai, warna, urut) VALUES (?,?,?,?,?,?,?,?,?)",
            [$kode, $d['nama'], 'kegiatan', $d['deskripsi'], $d['target'], $d['mulai'], $d['selesai'], WARNA_PROGRAM[$n % count(WARNA_PROGRAM)], 100 + $n]);
        simpan_alokasi($kode, (array)(input()['alokasi'] ?? []));
        catat_log('program_tambah', null, $d['nama']);
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    return ['kode' => $kode];
}

function h_pos_ubah(string $kode): array
{
    require_role('bendahara');
    $p = pos_ambil($kode);
    $d = data_pos_in($p['jenis'] === 'tetap');
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($p['jenis'] === 'tetap') {
            q('UPDATE pos SET nama = ?, deskripsi = ?, target = ? WHERE kode = ?', [$d['nama'], $d['deskripsi'], $d['target'], $kode]);
        } else {
            q('UPDATE pos SET nama = ?, deskripsi = ?, target = ?, mulai = ?, selesai = ? WHERE kode = ?',
                [$d['nama'], $d['deskripsi'], $d['target'], $d['mulai'], $d['selesai'], $kode]);
        }
        if (array_key_exists('alokasi', input())) simpan_alokasi($kode, (array)input()['alokasi']);
        catat_log('program_ubah', null, $d['nama']);
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    return ['ok' => true];
}

function h_pos_hapus(string $kode): array
{
    require_role('bendahara');
    $p = pos_ambil($kode);
    if ($p['jenis'] === 'tetap') throw new HttpError(422, 'Pos operasional dan pembangunan tidak bisa dihapus.');
    if ((int)q('SELECT COUNT(*) FROM transaksi WHERE pos = ? OR pos_ke = ?', [$kode, $kode])->fetchColumn()) {
        throw new HttpError(409, 'Program ini sudah punya transaksi. Tutup programnya, jangan dihapus.');
    }
    q('DELETE FROM pos WHERE kode = ?', [$kode]);
    catat_log('program_hapus', null, $p['nama']);
    return ['ok' => true];
}

/** Saldo pos per akun, hanya transaksi yang dihitung (bukan yang menunggu/ditolak). */
function saldo_pos_per_akun(string $kode): array
{
    $rows = q('SELECT t.*, p.status AS apv_status, p.jumlah AS apv_jumlah FROM transaksi t
               LEFT JOIN persetujuan p ON p.transaksi_id = t.id WHERE t.pos = ? OR t.pos_ke = ?', [$kode, $kode])->fetchAll();
    $s = [];
    foreach ($rows as $t) {
        $st = status_trx($t);
        if ($st === 'menunggu' || $st === 'tolak') continue;
        $j = (int)$t['jumlah'];
        if ($t['pos'] === $kode) $s[(int)$t['akun_id']] = ($s[(int)$t['akun_id']] ?? 0) + ($t['jenis'] === 'masuk' ? $j : -$j);
        if ($t['jenis'] === 'pindah' && $t['pos_ke'] === $kode) $s[(int)$t['akun_ke_id']] = ($s[(int)$t['akun_ke_id']] ?? 0) + $j;
    }
    return array_filter($s, fn($v) => $v !== 0);
}

function h_pos_tutup(string $kode): array
{
    $u = require_role('bendahara');
    $p = pos_aktif($kode);
    if ($p['jenis'] === 'tetap') throw new HttpError(422, 'Pos operasional dan pembangunan tidak bisa ditutup.');
    $menunggu = q('SELECT t.*, p.status AS apv_status, p.jumlah AS apv_jumlah FROM transaksi t LEFT JOIN persetujuan p ON p.transaksi_id = t.id
                   WHERE t.pos = ? AND t.perlu_persetujuan = 1', [$kode])->fetchAll();
    foreach ($menunggu as $t) {
        if (status_trx($t) === 'menunggu') throw new HttpError(422, 'Masih ada pengeluaran program ini yang menunggu persetujuan ketua. Selesaikan dulu sebelum menutup.');
    }
    $saldo = saldo_pos_per_akun($kode);
    $sisa = array_sum($saldo);
    $tujuan = str_in('tujuan', 30);
    $catatan = str_in('catatan', 500);
    if ($saldo) {
        if (!$tujuan) throw new HttpError(422, 'Pilih pos tujuan untuk sisa dana program.');
        if ($tujuan === $kode) throw new HttpError(422, 'Pos tujuan tidak boleh program itu sendiri.');
        pos_aktif($tujuan);
    }
    $tgl = date('Y-m-d');
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Nolkan saldo program di tiap akun: sisa (+) dialihkan ke pos tujuan,
        // kekurangan (-) di suatu akun ditutup dari pos tujuan di akun yang sama.
        foreach ($saldo as $akunId => $v) {
            if ($v > 0) {
                q('INSERT INTO transaksi (tgl, jenis, pos, akun_id, pos_ke, akun_ke_id, jumlah, ket, dibuat_oleh) VALUES (?,?,?,?,?,?,?,?,?)',
                    [$tgl, 'pindah', $kode, $akunId, $tujuan, $akunId, $v, 'Pengalihan sisa dana ' . $p['nama'] . ' (penutupan program)', $u['id']]);
            } else {
                q('INSERT INTO transaksi (tgl, jenis, pos, akun_id, pos_ke, akun_ke_id, jumlah, ket, dibuat_oleh) VALUES (?,?,?,?,?,?,?,?,?)',
                    [$tgl, 'pindah', $tujuan, $akunId, $kode, $akunId, -$v, 'Penutup kekurangan dana ' . $p['nama'] . ' (penutupan program)', $u['id']]);
            }
        }
        q("UPDATE pos SET status = 'ditutup', ditutup_pada = NOW(), ditutup_oleh = ?, catatan_tutup = ? WHERE kode = ?", [$u['id'], $catatan, $kode]);
        catat_log('program_tutup', null, ['program' => $p['nama'], 'sisa' => $sisa, 'tujuan' => $tujuan]);
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
    return ['ok' => true, 'sisa' => $sisa, 'tujuan' => $saldo ? $tujuan : null];
}

function h_pos_buka(string $kode): array
{
    require_role('bendahara');
    $p = pos_ambil($kode);
    if ($p['status'] !== 'ditutup') throw new HttpError(422, 'Program ini masih aktif.');
    q("UPDATE pos SET status = 'aktif', ditutup_pada = NULL, ditutup_oleh = NULL, catatan_tutup = NULL WHERE kode = ?", [$kode]);
    catat_log('program_buka', null, $p['nama']);
    return ['ok' => true];
}


/* ---------------- Kabar kegiatan (tulisan + foto) untuk Beranda ---------------- */

function daftar_kegiatan(): array
{
    $draf = (current_user()['peran'] ?? '') === 'bendahara';
    $foto = [];
    foreach (q('SELECT id, kegiatan_id FROM kegiatan_foto ORDER BY urut, id')->fetchAll() as $f) $foto[(int)$f['kegiatan_id']][] = (int)$f['id'];
    $rows = q('SELECT k.*, u.nama AS penulis FROM kegiatan k LEFT JOIN pengguna u ON u.id = k.dibuat_oleh '
        . ($draf ? '' : "WHERE k.status = 'terbit' ") . 'ORDER BY k.tanggal DESC, k.id DESC')->fetchAll();
    return array_map(fn($k) => [
        'id' => (int)$k['id'], 'judul' => $k['judul'], 'tanggal' => $k['tanggal'], 'pos' => $k['pos_kode'],
        'ringkasan' => $k['ringkasan'], 'isi' => $k['isi'], 'status' => $k['status'], 'penulis' => $k['penulis'],
        'foto' => $foto[(int)$k['id']] ?? [],
    ], $rows);
}

function h_kegiatan_simpan(?int $id = null): array
{
    $u = require_role('bendahara');
    if ($id !== null && !q('SELECT 1 FROM kegiatan WHERE id = ?', [$id])->fetchColumn()) throw new HttpError(404, 'Kabar kegiatan tidak ditemukan.');
    $judul = str_in('judul', 150, true);
    $tanggal = tanggal_in('tanggal') ?? date('Y-m-d');
    $pos = str_in('pos', 30);
    if ($pos !== null) pos_ambil($pos);
    $ringkasan = str_in('ringkasan', 300);
    $isi = trim((string)(input()['isi'] ?? ''));
    if (mb_strlen($isi) > 20000) throw new HttpError(422, 'Isi kabar terlalu panjang (maksimal 20.000 karakter).');
    $status = enum_in('status', ['terbit', 'draf'], false) ?? 'terbit';

    $files = cek_upload('foto', true, 12);
    $pdo = db();
    $pdo->beginTransaction();
    $tersimpan = [];
    try {
        if ($id === null) {
            q('INSERT INTO kegiatan (judul, tanggal, pos_kode, ringkasan, isi, status, dibuat_oleh) VALUES (?,?,?,?,?,?,?)',
                [$judul, $tanggal, $pos, $ringkasan, $isi ?: null, $status, $u['id']]);
            $id = (int)$pdo->lastInsertId();
            catat_log('kegiatan_tambah', $id, $judul);
        } else {
            q('UPDATE kegiatan SET judul = ?, tanggal = ?, pos_kode = ?, ringkasan = ?, isi = ?, status = ? WHERE id = ?',
                [$judul, $tanggal, $pos, $ringkasan, $isi ?: null, $status, $id]);
            catat_log('kegiatan_ubah', $id, $judul);
        }
        $hapus = input()['hapus_foto'] ?? [];
        foreach (is_array($hapus) ? array_map('intval', $hapus) : [] as $fid) {
            $f = q('SELECT file FROM kegiatan_foto WHERE id = ? AND kegiatan_id = ?', [$fid, $id])->fetch();
            if ($f) { q('DELETE FROM kegiatan_foto WHERE id = ?', [$fid]); @unlink(upload_dir() . '/' . $f['file']); }
        }
        // Urutan foto lama (foto pertama = sampul); foto baru menyusul di belakang
        $urutan = input()['urutan_foto'] ?? [];
        foreach (is_array($urutan) ? array_values(array_map('intval', $urutan)) : [] as $i => $fid) {
            q('UPDATE kegiatan_foto SET urut = ? WHERE id = ? AND kegiatan_id = ?', [$i, $fid, $id]);
        }
        $mulai = (int)q('SELECT COALESCE(MAX(urut), -1) + 1 FROM kegiatan_foto WHERE kegiatan_id = ?', [$id])->fetchColumn();
        if ((int)q('SELECT COUNT(*) FROM kegiatan_foto WHERE kegiatan_id = ?', [$id])->fetchColumn() + count($files) > 12) {
            throw new HttpError(422, 'Satu kabar maksimal berisi 12 foto.');
        }
        foreach ($files as $i => $f) {
            $nama = simpan_file($f);
            $tersimpan[] = $nama['file'];
            q('INSERT INTO kegiatan_foto (kegiatan_id, file, mime, ukuran, urut) VALUES (?,?,?,?,?)', [$id, $nama['file'], $nama['mime'], $nama['ukuran'], $mulai + $i]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        foreach ($tersimpan as $f) @unlink(upload_dir() . '/' . $f);
        throw $e;
    }
    return ['id' => $id];
}

function h_kegiatan_hapus(int $id): array
{
    require_role('bendahara');
    $k = q('SELECT judul FROM kegiatan WHERE id = ?', [$id])->fetch();
    if (!$k) throw new HttpError(404, 'Kabar kegiatan tidak ditemukan.');
    $files = q('SELECT file FROM kegiatan_foto WHERE kegiatan_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
    q('DELETE FROM kegiatan WHERE id = ?', [$id]);
    foreach ($files as $f) @unlink(upload_dir() . '/' . $f);
    catat_log('kegiatan_hapus', $id, $k['judul']);
    return ['ok' => true];
}

function h_foto_lihat(int $id): void
{
    require_read();
    $f = q("SELECT f.file, f.mime, k.status FROM kegiatan_foto f JOIN kegiatan k ON k.id = f.kegiatan_id WHERE f.id = ?", [$id])->fetch();
    if ($f && $f['status'] === 'draf' && (current_user()['peran'] ?? '') !== 'bendahara') $f = null;
    $path = $f ? upload_dir() . '/' . basename($f['file']) : null;
    if (!$path || !is_file($path)) throw new HttpError(404, 'Foto tidak ditemukan.');
    header('Content-Type: ' . $f['mime']);
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: public, max-age=604800');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
}


/* ---------------- Logo lembaga ---------------- */

/** Simpan logo: diperkecil ke sisi terpanjang 512 px, transparansi PNG/WEBP dipertahankan (disimpan sebagai PNG). */
/* ---------------- Gambar lembaga: logo & QRIS ---------------- */

/** logo: diperkecil ke 512 px (PNG, transparansi tetap). qris: maks. 1400 px agar kode tetap tajam saat dipindai. */
const GAMBAR_LEMBAGA = [
    'logo' => ['maks' => 512,  'label' => 'Logo'],
    'qris' => ['maks' => 1400, 'label' => 'Gambar QRIS'],
];

function simpan_gambar_lembaga(array $f, string $jenis): string
{
    $dir = upload_dir();
    $base = $jenis . '-' . bin2hex(random_bytes(6));
    $maks = GAMBAR_LEMBAGA[$jenis]['maks'];
    if (function_exists('imagecreatefromstring') && $f['mime'] !== 'image/gif') {
        $img = @imagecreatefromstring((string)file_get_contents($f['tmp']));
        if ($img) {
            $w = imagesx($img); $h = imagesy($img);
            $s = min(1, $maks / max($w, $h));
            $nw = max(1, (int)round($w * $s)); $nh = max(1, (int)round($h * $s));
            $dst = imagecreatetruecolor($nw, $nh);
            // Foto JPG (mis. hasil potret QRIS) tetap JPG agar ukurannya kecil; sisanya PNG dengan transparansi.
            if ($jenis === 'qris' && $f['mime'] === 'image/jpeg') {
                imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                imagejpeg($dst, "$dir/$base.jpg", 92);
                return "$base.jpg";
            }
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
            imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagepng($dst, "$dir/$base.png", 6);
            return "$base.png";
        }
    }
    $file = $base . '.' . MIME_BUKTI[$f['mime']];
    if (!move_uploaded_file($f['tmp'], "$dir/$file") && !copy($f['tmp'], "$dir/$file")) throw new HttpError(500, GAMBAR_LEMBAGA[$jenis]['label'] . ' tidak bisa disimpan.');
    return $file;
}

function h_gambar_unggah(string $jenis): array
{
    require_role('bendahara');
    $label = GAMBAR_LEMBAGA[$jenis]['label'];
    $files = cek_upload($jenis, true, 1);
    if (!$files) throw new HttpError(422, "Pilih file " . strtolower($label) . " (PNG, JPG, atau WEBP).");
    if ($files[0]['size'] > 3 * 1024 * 1024) throw new HttpError(422, "Ukuran $label maksimal 3 MB.");
    $lama = settings()[$jenis];
    $baru = simpan_gambar_lembaga($files[0], $jenis);
    q('REPLACE INTO pengaturan (k, v) VALUES (?, ?)', [$jenis, $baru]);
    if ($lama) @unlink(upload_dir() . '/' . basename($lama));
    catat_log($jenis . '_ubah');
    return settings();
}

function h_gambar_hapus(string $jenis): array
{
    require_role('bendahara');
    $lama = settings()[$jenis];
    q("REPLACE INTO pengaturan (k, v) VALUES (?, '')", [$jenis]);
    if ($lama) @unlink(upload_dir() . '/' . basename($lama));
    catat_log($jenis . '_hapus');
    return settings();
}

/** Logo & QRIS bersifat publik (identitas dan cara berdonasi), juga saat laporan tidak dibuka untuk publik. */
function h_gambar(string $jenis): void
{
    $file = settings()[$jenis];
    $path = $file ? upload_dir() . '/' . basename($file) : null;
    if (!$path || !is_file($path)) throw new HttpError(404, GAMBAR_LEMBAGA[$jenis]['label'] . ' belum diatur.');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    if (!in_array($mime, ['image/png', 'image/jpeg', 'image/webp', 'image/gif'], true)) throw new HttpError(404, 'Gambar tidak valid.');
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: public, max-age=31536000, immutable');
    header('X-Content-Type-Options: nosniff');
    if (isset($_GET['unduh'])) {
        $nama = preg_replace('/[^A-Za-z0-9]+/', '-', settings()['nama'] ?: 'lembaga');
        header('Content-Disposition: attachment; filename="' . strtoupper($jenis) . '-' . trim($nama, '-') . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
    }
    readfile($path);
}
