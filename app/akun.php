<?php
declare(strict_types=1);

/** Daftarkan akun baru. Hasil: ID pengguna, atau daftar pesan error. */
function daftar_akun(string $nama, string $email, string $password): int|array
{
    $error = [];
    if ($nama === '' || mb_strlen($nama) > 100) {
        $error[] = 'Nama wajib diisi, maksimal 100 karakter.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $error[] = 'Format email tidak benar.';
    }
    if (mb_strlen($password) < 8) {
        $error[] = 'Password minimal 8 karakter.';
    } elseif (strlen($password) > 72) { // batas bcrypt, sisanya akan diabaikan diam-diam
        $error[] = 'Password maksimal 72 karakter.';
    }
    if ($error) {
        return $error;
    }
    try {
        db()->prepare('INSERT INTO users (nama, email, password_hash) VALUES (?, ?, ?)')
            ->execute([$nama, mb_strtolower($email), password_hash($password, PASSWORD_BCRYPT)]);
    } catch (PDOException $err) {
        if (data_ganda($err)) {
            return ['Email ini sudah terdaftar. Silakan login.'];
        }
        throw $err;
    }
    return (int) db()->lastInsertId();
}

// ---- Pembatasan percobaan login ----

const JENDELA_LOGIN = 900;      // 15 menit
const MAKS_GAGAL_AKUN = 5;      // per email dari satu IP
const MAKS_GAGAL_IP = 50;       // per IP, longgar karena satu kampus bisa memakai IP yang sama

/** IP pengunjung. Di belakang ALB, alamat aslinya ada di entri terakhir X-Forwarded-For. */
function ip_klien(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $terusan = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
    // Header ini hanya dipercaya kalau pengirimnya dari dalam VPC, karena siapa pun bisa memalsukannya.
    if ($terusan !== '' && str_starts_with($ip, '10.0.')) {
        $akhir = trim(substr($terusan, (int) strrpos(',' . $terusan, ',')));
        return filter_var($akhir, FILTER_VALIDATE_IP) ? $akhir : $ip;
    }
    return $ip;
}

/** @return array<string, int> kunci => batas */
function kunci_login(string $email): array
{
    $ip = ip_klien();
    return [
        hash('sha256', 'akun|' . mb_strtolower($email) . '|' . $ip) => MAKS_GAGAL_AKUN,
        hash('sha256', 'ip|' . $ip) => MAKS_GAGAL_IP,
    ];
}

function login_dibatasi(string $email): bool
{
    $q = db()->prepare('SELECT jumlah FROM login_gagal WHERE kunci = ? AND mulai > ?');
    foreach (kunci_login($email) as $kunci => $batas) {
        $q->execute([$kunci, time() - JENDELA_LOGIN]);
        if ((int) $q->fetchColumn() >= $batas) {
            return true;
        }
    }
    return false;
}

function catat_login_gagal(string $email): void
{
    $kini = time();
    $lama = $kini - JENDELA_LOGIN;
    $q = db()->prepare('INSERT INTO login_gagal (kunci, jumlah, mulai) VALUES (?, 1, ?)
        ON DUPLICATE KEY UPDATE jumlah = IF(mulai <= ?, 1, jumlah + 1), mulai = IF(mulai <= ?, ?, mulai)');
    foreach (array_keys(kunci_login($email)) as $kunci) {
        $q->execute([$kunci, $kini, $lama, $lama, $kini]);
    }
    if (random_int(1, 50) === 1) { // sesekali bersihkan catatan lama
        db()->prepare('DELETE FROM login_gagal WHERE mulai <= ?')->execute([$lama]);
    }
}

function lupakan_login_gagal(string $email): void
{
    db()->prepare('DELETE FROM login_gagal WHERE kunci = ?')->execute([array_key_first(kunci_login($email))]);
}

/** Hasil: ID pengguna, atau null kalau email atau password salah. */
function cek_login(string $email, string $password): ?int
{
    $q = db()->prepare('SELECT id, password_hash FROM users WHERE email = ?');
    $q->execute([mb_strtolower($email)]);
    $akun = $q->fetch();
    // Email yang tidak terdaftar tetap diproses dengan hash palsu, supaya lamanya sama
    // dan orang tidak bisa menebak email mana yang terdaftar.
    $hash = $akun['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
    return password_verify($password, $hash) && $akun ? (int) $akun['id'] : null;
}

function masuk(int $id): void
{
    session_regenerate_id(true); // ID sesi baru setelah login (mencegah session fixation)
    $_SESSION = ['user_id' => $id];
}

function keluar(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}
