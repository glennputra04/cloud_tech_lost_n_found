<?php
require __DIR__ . '/../app/bootstrap.php';

$kembali = tujuan_aman(masukan($_POST, 'kembali') ?: masukan($_GET, 'kembali'));
$errorLogin = $errorDaftar = [];
$nama = masukan($_POST, 'nama');
$email = masukan($_POST, 'email');
$aksi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = masukan($_POST, 'aksi');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : ''; // tanpa trim: spasi boleh jadi bagian password

    if ($aksi === 'logout') {
        keluar();
        pesan('sukses', 'Kamu sudah logout.');
        alihkan('index.php');
    }
    if ($aksi === 'login') {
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
            $errorLogin = ['Terlalu banyak percobaan login. Coba lagi 15 menit lagi.'];
        } else {
            catat_login_gagal($email);
            $errorLogin = ['Email atau password salah.'];
        }
    }
    if ($aksi === 'daftar') {
        $hasil = daftar_akun($nama, $email, $password);
        if (is_int($hasil)) {
            masuk($hasil);
            pesan('sukses', 'Akunmu sudah dibuat.');
            alihkan($kembali);
        }
        $errorDaftar = $hasil;
    }
}
if (pengguna()) {
    alihkan($kembali);
}

tampilkan('header', ['judul' => 'Login']);
?>
<div class="mx-auto grid max-w-4xl items-start gap-6 md:grid-cols-2">
    <form method="post" class="panel space-y-4">
        <?= input_csrf() ?><input type="hidden" name="kembali" value="<?= e($kembali) ?>">
        <h1 class="text-xl font-bold text-slate-900">Login</h1>
        <?php tampilkan('error', ['error' => $errorLogin]) ?>
        <div><label for="l-email" class="label">Email</label><input id="l-email" name="email" type="email" value="<?= $aksi === 'login' ? e($email) : '' ?>" required maxlength="190" autocomplete="email" class="isian"></div>
        <div><label for="l-pass" class="label">Password</label><input id="l-pass" name="password" type="password" required autocomplete="current-password" class="isian"></div>
        <button name="aksi" value="login" class="tombol w-full">Login</button>
    </form>
    <form method="post" class="panel space-y-4">
        <?= input_csrf() ?><input type="hidden" name="kembali" value="<?= e($kembali) ?>">
        <h2 class="text-xl font-bold text-slate-900">Belum punya akun?</h2>
        <?php tampilkan('error', ['error' => $errorDaftar]) ?>
        <div><label for="d-nama" class="label">Nama</label><input id="d-nama" name="nama" value="<?= e($nama) ?>" required maxlength="100" autocomplete="name" class="isian"></div>
        <div><label for="d-email" class="label">Email</label><input id="d-email" name="email" type="email" value="<?= $aksi === 'daftar' ? e($email) : '' ?>" required maxlength="190" autocomplete="email" class="isian"></div>
        <div><label for="d-pass" class="label">Password</label><input id="d-pass" name="password" type="password" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="p-pass" class="isian"><p id="p-pass" class="petunjuk">Minimal 8 karakter.</p></div>
        <button name="aksi" value="daftar" class="tombol-sekunder w-full">Daftar</button>
    </form>
</div>
<?php tampilkan('footer');
