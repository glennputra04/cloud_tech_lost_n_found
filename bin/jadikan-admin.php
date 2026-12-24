<?php
// Jadikan akun yang sudah terdaftar sebagai admin. Email dibaca dari stdin.
declare(strict_types=1);
require __DIR__ . '/../app/db.php';
$email = mb_strtolower(trim((string) stream_get_contents(STDIN)));
$q = koneksi()->prepare("UPDATE users SET role = 'admin' WHERE email = ?");
$q->execute([$email]);
$ada = koneksi()->prepare('SELECT nama, role FROM users WHERE email = ?');
$ada->execute([$email]);
$akun = $ada->fetch();
echo $akun ? "{$akun['nama']} sekarang {$akun['role']}\n" : "Email $email belum terdaftar. Daftar dulu lewat halaman Login.\n";
exit($akun ? 0 : 1);
