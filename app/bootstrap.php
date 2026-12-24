<?php
// Dimuat paling awal oleh setiap halaman di folder public/.
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');


// Kesalahan tak terduga: detailnya hanya masuk log server, pengunjung melihat pesan singkat.
set_exception_handler(function (Throwable $err): void {
    error_log((string) $err);
    if (!headers_sent()) {
        http_response_code($err instanceof PDOException ? 503 : 500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><html lang="id"><meta charset="utf-8"><title>Sedang bermasalah</title>'
        . '<p>Layanan sedang bermasalah. Coba lagi beberapa saat.</p>';
});

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/db.php';
require __DIR__ . '/sesi.php';
require __DIR__ . '/fungsi.php';
require __DIR__ . '/cocok.php';
require __DIR__ . '/akun.php';
require __DIR__ . '/barang.php';
require __DIR__ . '/foto.php';
require __DIR__ . '/klaim.php';

// Browser hanya boleh memuat isi dari situs ini, font Google, dan bucket foto kita.
// Kalau ada skrip jahat yang lolos, browser tetap menolak menjalankannya.
// connect-src 'self': JavaScript hanya boleh meminta data ke situs ini (dipakai filter status di beranda).
header("Content-Security-Policy: default-src 'none'; script-src 'self'; connect-src 'self'; style-src 'self' https://fonts.googleapis.com; "
    . "font-src https://fonts.gstatic.com; img-src 'self' blob: https://" . konfigurasi()['bucket'] . '.s3.amazonaws.com; '
    . "form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

mulai_sesi();
