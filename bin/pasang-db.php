<?php
// Memasang skema dan user aplikasi. Aman diulang. Password master dibaca dari stdin, tidak disimpan di EC2.
declare(strict_types=1);
require __DIR__ . '/../app/db.php';

$master = koneksi('lfadmin', trim((string) stream_get_contents(STDIN)));
$sql = preg_replace('/--.*$/m', '', file_get_contents(__DIR__ . '/../sql/schema.sql'));
foreach (array_filter(array_map('trim', explode(';', $sql))) as $perintah) {
    $master->exec($perintah);
}

// User aplikasi hanya boleh membaca dan mengubah data, tidak bisa menghapus atau mengubah tabel.
$k = konfigurasi();
$user = $master->quote($k['db_user']) . "@'%'";
$sandi = $master->quote($k['db_password']);
$ssl = $k['db_ca'] ? 'REQUIRE SSL' : '';
$master->exec("CREATE USER IF NOT EXISTS $user IDENTIFIED BY $sandi");
$master->exec("ALTER USER $user IDENTIFIED BY $sandi $ssl");
$master->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON `{$k['db_nama']}`.* TO $user");

$app = koneksi();
echo 'MySQL  : ', $app->query('SELECT VERSION()')->fetchColumn(), "\n";
echo 'TLS    : ', $app->query("SHOW STATUS LIKE 'Ssl_cipher'")->fetch()['Value'] ?: 'tidak aktif', "\n";
echo 'Tabel  : ', implode(', ', $app->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN)), "\n";
