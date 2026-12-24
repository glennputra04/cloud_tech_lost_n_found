<?php
require __DIR__ . '/../app/bootstrap.php';
$saya = wajib_login();
$error = [];
$isi = array_fill_keys(['nama', 'deskripsi', 'lokasi', 'tanggal', 'ciri_rahasia'], '')
    + ['jenis' => masukan($_GET, 'jenis') === 'ditemukan' ? 'ditemukan' : 'hilang'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        // Kiriman melebihi post_max_size: PHP membuang semua isinya, termasuk token CSRF.
        $error = ['Ukuran foto maksimal 5 MB. Isi formnya sekali lagi dengan foto yang lebih kecil.'];
    } else {
        cek_csrf();
        [$isi, $error] = periksa_laporan($_POST);
        if ($salahFoto = periksa_foto($_FILES['foto'] ?? null)) {
            $error[] = $salahFoto;
        }
        if (!$error) {
            $jpg = olah_foto($_FILES['foto']['tmp_name']);
            $key = null;
            if ($jpg === null) {
                $error[] = 'File foto rusak. Coba foto lain.';
            } else {
                try {
                    $key = unggah_foto($jpg);
                    $id = simpan_laporan($saya['id'], $isi, $key);
                } catch (Throwable $err) {
                    error_log('Laporan gagal disimpan: ' . $err->getMessage());
                    hapus_foto($key); // jangan tinggalkan foto tanpa laporan
                    $error[] = 'Laporan belum tersimpan karena gangguan. Coba kirim lagi.';
                }
            }
        }
        if (!$error) {
            // Laporan sudah aman di database. Kalau Rekognition gagal, hanya labelnya yang kosong.
            if (beri_label($id, $key)) {
                pesan('sukses', 'Laporanmu sudah tersimpan.');
            } else {
                pesan('info', 'Laporanmu sudah tersimpan, tapi label fotonya belum bisa dibuat.');
            }
            alihkan("detail.php?id=$id");
        }
    }
    http_response_code(422);
}

tampilkan('header', ['judul' => 'Lapor Barang']);
?>
<div class="mx-auto max-w-2xl">
    <h1 class="text-2xl font-bold text-slate-900">Lapor barang</h1>
    <p class="mt-1 text-sm text-slate-500">Semua kolom wajib diisi.</p>
    <form method="post" enctype="multipart/form-data" class="panel mt-6 space-y-5">
        <?= input_csrf() ?>
        <?php tampilkan('error', ['error' => $error]) ?>
        <fieldset>
            <legend class="label">Jenis laporan</legend>
            <div class="grid grid-cols-2 gap-3">
                <?php foreach (['hilang' => 'Saya kehilangan', 'ditemukan' => 'Saya menemukan'] as $nilai => $teks): ?>
                <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-300 px-4 py-3 text-sm font-medium has-checked:border-indigo-600 has-checked:bg-indigo-50 has-checked:text-indigo-700">
                    <input type="radio" name="jenis" value="<?= $nilai ?>" <?= $nilai === $isi['jenis'] ? 'checked' : '' ?> required class="accent-indigo-600"><?= $teks ?>
                </label>
                <?php endforeach ?>
            </div>
        </fieldset>
        <div>
            <label for="nama" class="label">Nama barang</label>
            <input id="nama" name="nama" required maxlength="120" placeholder="Contoh: Tas ransel biru" value="<?= e($isi['nama']) ?>" class="isian">
        </div>
        <div>
            <label for="deskripsi" class="label">Deskripsi</label>
            <textarea id="deskripsi" name="deskripsi" required maxlength="2000" rows="3" aria-describedby="p-deskripsi" class="isian"><?= e($isi['deskripsi']) ?></textarea>
            <p id="p-deskripsi" class="petunjuk">Tampil untuk semua orang. Jangan tulis ciri rahasianya di sini.</p>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="lokasi" class="label">Lokasi</label>
                <input id="lokasi" name="lokasi" required maxlength="150" placeholder="Contoh: Perpustakaan lantai 2" value="<?= e($isi['lokasi']) ?>" class="isian">
            </div>
            <div>
                <label for="tanggal" class="label">Tanggal hilang atau ditemukan</label>
                <input id="tanggal" name="tanggal" type="date" value="<?= e($isi['tanggal']) ?>" required max="<?= date('Y-m-d') ?>" class="isian">
            </div>
        </div>
        <div>
            <label for="foto" class="label">Foto</label>
            <input id="foto" name="foto" type="file" required accept="image/jpeg,image/png" aria-describedby="p-foto e-foto" data-preview="preview-foto" data-error="e-foto"
                   class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-indigo-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-indigo-700">
            <p id="p-foto" class="petunjuk">JPG atau PNG, maksimal 5 MB. Data lokasi di dalam foto dihapus otomatis.</p>
            <p id="e-foto" role="alert" class="mt-1.5 text-sm text-red-700" hidden></p>
            <img id="preview-foto" alt="Preview foto yang dipilih" class="mt-3 max-h-64 rounded-xl border border-slate-200" hidden>
        </div>
        <div class="rounded-xl bg-amber-50 p-4">
            <label for="ciri" class="label">Ciri rahasia</label>
            <textarea id="ciri" name="ciri_rahasia" required maxlength="1000" rows="2" aria-describedby="p-ciri" class="isian"><?= e($isi['ciri_rahasia']) ?></textarea>
            <p id="p-ciri" class="petunjuk">Hanya dilihat admin untuk memastikan pemilik aslinya. Contoh: isi saku dalam, goresan, atau stiker.</p>
        </div>
        <button class="tombol w-full disabled:opacity-60" data-tunggu="Mengirim laporan">Kirim laporan</button>
    </form>
</div>
<?php tampilkan('footer');
