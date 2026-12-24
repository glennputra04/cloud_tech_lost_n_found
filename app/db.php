<?php
declare(strict_types=1);

/** Konfigurasi disimpan di luar web root dan di luar Git. Contoh isi: config.example.php */
function konfigurasi(): array
{
    static $isi = null;
    return $isi ??= require (getenv('LF_CONFIG') ?: '/etc/lostfound/config.php');
}

/** Satu koneksi untuk satu permintaan halaman. */
function db(): PDO
{
    static $db = null;
    return $db ??= koneksi();
}

/** Apakah error ini karena data ganda (melanggar UNIQUE)? */
function data_ganda(PDOException $err): bool
{
    return ($err->errorInfo[1] ?? 0) === 1062;
}

/** Koneksi ke MySQL. Tanpa argumen memakai user aplikasi yang haknya terbatas. */
function koneksi(?string $user = null, ?string $password = null, int $batasDetik = 5): PDO
{
    $k = konfigurasi();
    $opsi = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false, // prepared statement asli di server
        PDO::ATTR_TIMEOUT            => $batasDetik,
    ];
    if ($k['db_ca']) {
        $opsi[PDO::MYSQL_ATTR_SSL_CA] = $k['db_ca']; // koneksi terenkripsi dan sertifikat RDS diperiksa
    }
    $db = new PDO("mysql:host={$k['db_host']};port={$k['db_port']};dbname={$k['db_nama']};charset=utf8mb4",
        $user ?? $k['db_user'], $password ?? $k['db_password'], $opsi);
    $db->exec("SET time_zone = '+00:00'");
    return $db;
}
