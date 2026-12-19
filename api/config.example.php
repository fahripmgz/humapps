<?php
// Salin file ini menjadi config.php lalu sesuaikan isinya.
return [
    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'kas_donasi',
        'user'    => 'root',
        'pass'    => '',
    ],
    // Folder penyimpanan foto/nota. Sebaiknya di luar public_html jika hosting mengizinkan.
    'upload_dir'    => __DIR__ . '/storage/bukti',
    'max_upload_mb' => 10,
    // Isi hanya saat pengembangan, jika frontend berjalan di alamat lain (mis. http://localhost:5173)
    'allowed_origins' => [],
    'timezone' => 'Asia/Jakarta',
];
