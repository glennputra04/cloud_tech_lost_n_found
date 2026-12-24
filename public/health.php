<?php
// Dipakai ALB untuk memeriksa apakah EC2 ini layak menerima pengunjung.
// Tidak memakai sesi atau bootstrap.php supaya ringan dan tidak mengisi tabel sessions.
declare(strict_types=1);
require __DIR__ . '/../app/db.php';

try {
    koneksi(batasDetik: 3)->query('SELECT 1');
    $sehat = true;
} catch (Throwable $err) {
    error_log('Health check gagal: ' . $err->getMessage()); // detail hanya di log, tidak ke publik
    $sehat = false;
}
http_response_code($sehat ? 200 : 503);
header('Content-Type: application/json');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
echo json_encode([
    'status'   => $sehat ? 'ok' : 'error',
    'database' => $sehat ? 'connected' : 'disconnected',
    'hostname' => gethostname(),
]);
