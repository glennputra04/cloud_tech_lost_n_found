<?php
require __DIR__ . '/../app/bootstrap.php';

$kembali = tujuan_aman(masukan($_POST, 'kembali') ?: masukan($_GET, 'kembali'));
$error = [];
$email = masukan($_POST, 'email');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = masukan($_POST, 'aksi');

    if ($aksi === 'logout') {
        keluar();
        pesan('sukses', 'Kamu sudah logout.');
        alihkan('index.php');
    }
    if ($aksi === 'login') {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : ''; // tanpa trim: spasi boleh jadi bagian password
        $dibatasi = login_dibatasi($email);
        $id = $dibatasi ? null : cek_login($email, $password);
        if ($id !== null) {
            lupakan_login_gagal($email);
            masuk($id);
            pesan('sukses', 'Selamat datang, ' . pengguna()['nama'] . '.');
            alihkan($kembali);
        }
        if ($dibatasi) {
            http_response_code(429);
            $error = ['Terlalu banyak percobaan login. Coba lagi 15 menit lagi.'];
        } else {
            catat_login_gagal($email);
            $error = ['Email atau password salah.'];
        }
    }
}
if (pengguna()) {
    alihkan($kembali);
}

tampilkan('header', ['judul' => 'Login', 'penuh' => true]);
?>
<div class="grid lg:min-h-[42rem] lg:grid-cols-2">
    <?php tampilkan('bingkai-akun', ['gambar' => 'kampus.webp', 'kalimat' => 'Mungkin barangmu sudah ada yang menemukan.']) ?>
    <div class="flex items-center justify-center px-4 py-12 sm:px-10">
        <form method="post" class="w-full max-w-sm space-y-5">
            <?= input_csrf() ?><input type="hidden" name="kembali" value="<?= e($kembali) ?>">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900">Login</h1>
                <p class="mt-2 text-slate-600">Masuk untuk melapor dan mengajukan klaim.</p>
            </div>
            <?php tampilkan('error', ['error' => $error]) ?>
            <div><label for="email" class="label">Email</label><input id="email" name="email" type="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email" class="isian"></div>
            <div><label for="password" class="label">Password</label><?php tampilkan('password', ['atribut' => 'autocomplete="current-password"']) ?></div>
            <button name="aksi" value="login" class="tombol w-full">Login</button>
            <p class="text-center text-sm text-slate-600">Belum punya akun? <a href="daftar.php?kembali=<?= rawurlencode($kembali) ?>" class="tautan">Daftar</a></p>
        </form>
    </div>
</div>
<?php tampilkan('footer');
