<?php
require __DIR__ . '/../app/bootstrap.php';

$kembali = tujuan_aman(masukan($_POST, 'kembali') ?: masukan($_GET, 'kembali'));
$error = [];
$nama = masukan($_POST, 'nama');
$email = masukan($_POST, 'email');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    if (!pengguna()) {
        $hasil = daftar_akun($nama, $email, is_string($_POST['password'] ?? null) ? $_POST['password'] : '');
        if (is_int($hasil)) {
            masuk($hasil);
            pesan('sukses', 'Akunmu sudah dibuat.');
            alihkan($kembali);
        }
        $error = $hasil;
    }
}
if (pengguna()) {
    alihkan($kembali);
}

tampilkan('header', ['judul' => 'Daftar', 'penuh' => true]);
?>
<div class="grid lg:min-h-[42rem] lg:grid-cols-2">
    <div class="flex items-center justify-center px-4 py-12 sm:px-10">
        <form method="post" class="w-full max-w-sm space-y-5">
            <?= input_csrf() ?><input type="hidden" name="kembali" value="<?= e($kembali) ?>">
            <div>
                <h1 class="text-3xl font-bold tracking-tight text-slate-900">Buat akun</h1>
                <p class="mt-2 text-slate-600">Satu akun untuk melapor dan mengajukan klaim.</p>
            </div>
            <?php tampilkan('error', ['error' => $error]) ?>
            <div><label for="nama" class="label">Nama</label><input id="nama" name="nama" value="<?= e($nama) ?>" required maxlength="100" autocomplete="name" class="isian"></div>
            <div><label for="email" class="label">Email</label><input id="email" name="email" type="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email" class="isian"></div>
            <div>
                <label for="password" class="label">Password</label>
                <?php tampilkan('password', ['atribut' => 'minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="p-kuat" data-kuat="p-kuat"']) ?>
                <div class="mt-2.5 grid grid-cols-3 gap-1.5" aria-hidden="true"><span class="kuat"></span><span class="kuat"></span><span class="kuat"></span></div>
                <p id="p-kuat" class="petunjuk" aria-live="polite">Minimal 8 karakter.</p>
            </div>
            <button class="tombol w-full">Daftar</button>
            <p class="text-center text-sm text-slate-600">Sudah punya akun? <a href="login.php?kembali=<?= rawurlencode($kembali) ?>" class="tautan">Login</a></p>
        </form>
    </div>
    <?php tampilkan('bingkai-akun', ['gambar' => 'jalan.webp', 'kalimat' => 'Satu laporan bisa mengantar barang pulang.']) ?>
</div>
<?php tampilkan('footer');
