<?php
declare(strict_types=1);

const PER_HALAMAN = 8;
const NAMA_STATUS = ['hilang' => 'Hilang', 'ditemukan' => 'Ditemukan', 'diambil' => 'Sudah diambil'];
const WARNA_STATUS = [
    'hilang'    => 'bg-red-100 text-red-700',
    'ditemukan' => 'bg-green-100 text-green-800',
    'diambil'   => 'bg-slate-200 text-slate-600',
];

/** Escape output supaya teks dari pengguna tidak dijalankan sebagai HTML (mencegah XSS). */
function e(string|int|float|null $teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Ambil teks dari $_GET/$_POST. Array atau nilai aneh dianggap kosong. */
function masukan(array $sumber, string $kunci): string
{
    $nilai = $sumber[$kunci] ?? '';
    return is_string($nilai) ? trim($nilai) : '';
}

/** Alamat file CSS/JS. Versinya dari isi file, supaya browser tidak memakai versi lama setelah deploy. */
function aset(string $nama): string
{
    return "assets/$nama?v=" . substr(md5_file(__DIR__ . "/../public/assets/$nama"), 0, 8);
}

/** Ikon garis sederhana, digambar langsung di HTML. */
function ikon(string $nama, string $kelas = 'size-5'): string
{
    $gambar = [
        'cari'    => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m20 20-4.5-4.5"/>',
        'lokasi'  => '<path d="M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.500C5 14.800 12 21 12 21Z"/><circle cx="12" cy="9.500" r="2.500"/>',
        'tanggal' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/>',
        'foto'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10.500" r="1.500"/><path d="m4 18 5.500-5 3.500 3 3-2.500 4.500 4"/>',
        'panah'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'tutup'   => '<path d="M6 6l12 12M18 6 6 18"/>',
        'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'mata'    => '<path d="M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12Z"/><circle cx="12" cy="12" r="3"/>',
        'tautan'  => '<path d="M10 14a4 4 0 0 0 5.700 0l3-3A4 4 0 0 0 13 5.300l-1 1M14 10a4 4 0 0 0-5.700 0l-3 3A4 4 0 0 0 11 18.700l1-1"/>',
        'filter'  => '<path d="M4 5h16l-6.500 7.500V18l-3 2v-7.500z"/>',
        'cek'     => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
    ][$nama];
    return '<svg class="' . $kelas . ' shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $gambar . '</svg>';
}

function tampilkan(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require __DIR__ . "/views/$view.php";
}

function alihkan(string $tujuan): never
{
    header("Location: $tujuan", true, 303);
    exit;
}

/** Hentikan halaman dengan kode HTTP dan pesan yang ramah. */
function gagal(int $kode, string $judul, string $isi): never
{
    http_response_code($kode);
    tampilkan('header', ['judul' => $judul]);
    tampilkan('kosong', ['judul' => $judul, 'isi' => $isi]);
    tampilkan('footer');
    exit;
}

// ---- Status barang ----

/** 'hilang', 'ditemukan', atau 'diambil'. */
function status_barang(array $barang): string
{
    return $barang['status'] === 'diambil' ? 'diambil' : $barang['jenis'];
}

function badge(array $barang): string
{
    $s = status_barang($barang);
    return '<span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold '
        . WARNA_STATUS[$s] . '">' . NAMA_STATUS[$s] . '</span>';
}

function tanggal_id(string $tanggal): string
{
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = new DateTimeImmutable($tanggal);
    return $t->format('j ') . $bulan[(int) $t->format('n') - 1] . $t->format(' Y');
}

/** Waktu database (UTC) menjadi tanggal WIB. */
function tanggal_wib(string $utc): string
{
    $t = new DateTimeImmutable($utc, new DateTimeZone('UTC'));
    return tanggal_id($t->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('Y-m-d'));
}

// ---- Login dan hak akses ----

/** Pengguna yang sedang login. Dibaca dari database, jadi perubahan role langsung berlaku. */
function pengguna(): ?array
{
    static $cache = [];
    $id = $_SESSION['user_id'] ?? null;
    if ($id === null) {
        return null;
    }
    if (!array_key_exists($id, $cache)) {
        $q = db()->prepare('SELECT id, nama, email, role FROM users WHERE id = ?');
        $q->execute([$id]);
        $cache[$id] = $q->fetch() ?: null;
    }
    return $cache[$id];
}

function adalah_admin(): bool
{
    return (pengguna()['role'] ?? '') === 'admin';
}

function wajib_login(): array
{
    if (!pengguna()) {
        pesan('info', 'Silakan login dulu untuk melanjutkan.');
        alihkan('login.php?kembali=' . rawurlencode(basename($_SERVER['SCRIPT_NAME'])
            . ($_SERVER['QUERY_STRING'] ?? '' ? '?' . $_SERVER['QUERY_STRING'] : '')));
    }
    return pengguna();
}

function wajib_admin(): array
{
    $p = wajib_login();
    if (!adalah_admin()) {
        gagal(403, 'Khusus admin', 'Akunmu tidak punya akses ke halaman ini.');
    }
    return $p;
}

/** Hanya halaman kita sendiri yang boleh jadi tujuan setelah login (mencegah open redirect). */
function tujuan_aman(string $tujuan): string
{
    return preg_match('/^(index|lapor|detail|admin)\.php(\?[a-z0-9=&_-]*)?$/iD', $tujuan) ? $tujuan : 'index.php';
}

// ---- Pesan sekali tampil ----

function pesan(string $jenis, string $isi): void
{
    $_SESSION['pesan'][] = ['jenis' => $jenis, 'isi' => $isi];
}

function ambil_pesan(): array
{
    $semua = $_SESSION['pesan'] ?? [];
    unset($_SESSION['pesan']);
    return $semua;
}

// ---- CSRF: form hanya diterima kalau dikirim dari halaman kita sendiri ----

function token_csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function input_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . token_csrf() . '">';
}

function cek_csrf(): void
{
    if (!hash_equals(token_csrf(), masukan($_POST, 'csrf'))) {
        gagal(403, 'Form kedaluwarsa', 'Muat ulang halaman, lalu kirim formnya sekali lagi.');
    }
}
