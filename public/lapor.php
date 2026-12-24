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
<div class="grid items-start gap-10 lg:grid-cols-[1fr_20rem]" data-lapor>
<div>
    <h1 class="text-3xl font-bold tracking-tight text-slate-900">Lapor barang</h1>
    <p class="mt-2 text-slate-600">Semua kolom wajib diisi.</p>
    <form method="post" enctype="multipart/form-data" class="mt-8 space-y-6">
        <?= input_csrf() ?>
        <?php tampilkan('error', ['error' => $error]) ?>
        <fieldset>
            <legend class="label">Jenis laporan</legend>
            <div class="grid grid-cols-2 gap-3">
                <?php foreach (['hilang' => 'Saya kehilangan', 'ditemukan' => 'Saya menemukan'] as $nilai => $teks): ?>
                <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-slate-300 px-4 py-3.5 text-sm font-semibold transition hover:border-indigo-400 has-checked:border-indigo-600 has-checked:bg-indigo-50 has-checked:text-indigo-700">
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
            <textarea id="deskripsi" name="deskripsi" required maxlength="2000" rows="3" data-hitung="h-deskripsi" aria-describedby="p-deskripsi" class="isian"><?= e($isi['deskripsi']) ?></textarea>
            <p id="p-deskripsi" class="petunjuk">Tampil untuk semua orang. Jangan tulis ciri rahasianya di sini. <span id="h-deskripsi" class="tabular-nums"></span></p>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="lokasi" class="label">Lokasi</label>
                <input id="lokasi" name="lokasi" required maxlength="150" placeholder="Contoh: Perpustakaan lantai 2" value="<?= e($isi['lokasi']) ?>" class="isian">
            </div>
            <div>
                <label for="tanggal" class="label">Tanggal hilang atau ditemukan</label>
                <input id="tanggal" name="tanggal" type="date" value="<?= e($isi['tanggal']) ?>" required max="<?= date('Y-m-d') ?>" class="isian">
                <div class="mt-2 flex gap-2">
                    <button type="button" class="pil" data-tanggal="<?= date('Y-m-d') ?>">Hari ini</button>
                    <button type="button" class="pil" data-tanggal="<?= date('Y-m-d', strtotime('-1 day')) ?>">Kemarin</button>
                </div>
            </div>
        </div>
        <div>
            <label for="foto" class="label">Foto</label>
            <div class="zona" data-zona>
                <span class="text-indigo-600"><?= ikon('foto', 'size-9') ?></span>
                <p class="text-sm font-medium text-slate-700">Tarik foto ke sini, atau pilih dari perangkatmu</p>
            <input id="foto" name="foto" type="file" required accept="image/jpeg,image/png" aria-describedby="p-foto e-foto" data-preview="preview-foto" data-error="e-foto"
                   class="block max-w-full text-sm text-slate-600 file:mr-3 file:rounded-xl file:border-0 file:bg-indigo-600 file:min-h-11 file:px-4 file:text-sm file:font-semibold file:text-white hover:file:bg-indigo-700">
                <img id="preview-foto" alt="Preview foto yang dipilih" class="max-h-56 rounded-xl" hidden>
            </div>
            <p id="p-foto" class="petunjuk">JPG atau PNG, maksimal 5 MB. Data lokasi di dalam foto dihapus otomatis.</p>
            <p id="e-foto" role="alert" class="mt-1.5 text-sm text-red-700" hidden></p>
        </div>
        <div class="rounded-2xl bg-amber-50 p-5">
            <label for="ciri" class="label">Ciri rahasia</label>
            <textarea id="ciri" name="ciri_rahasia" required maxlength="1000" rows="2" aria-describedby="p-ciri" class="isian"><?= e($isi['ciri_rahasia']) ?></textarea>
            <p id="p-ciri" class="petunjuk">Hanya dilihat admin untuk memastikan pemilik aslinya. Contoh: isi saku dalam, goresan, atau stiker.</p>
        </div>
        <button class="tombol w-full disabled:opacity-60" data-tunggu="Mengirim laporan">Kirim laporan</button>
    </form>
</div>
<aside class="sticky top-24 hidden lg:block" aria-hidden="true">
    <p class="label">Tampilan di daftar barang</p>
    <div class="kartu pointer-events-none">
        <span class="relative block">
            <span class="grid aspect-4/3 place-items-center bg-indigo-50 text-indigo-300"><?= ikon('foto', 'size-12') ?></span>
            <img alt="" data-kartu-foto class="absolute inset-0 size-full object-cover" hidden>
            <span class="absolute left-3 top-3"><span data-kartu="hilang"><?= badge(['status' => 'aktif', 'jenis' => 'hilang']) ?></span><span data-kartu="ditemukan" hidden><?= badge(['status' => 'aktif', 'jenis' => 'ditemukan']) ?></span></span>
        </span>
        <span class="flex flex-col gap-2 p-4">
            <strong class="break-words font-semibold text-slate-900" data-salin="nama">Nama barang</strong>
            <span class="flex items-start gap-1.5 text-sm text-slate-600"><?= ikon('lokasi', 'mt-0.5 size-4') ?><span class="min-w-0 break-words" data-salin="lokasi">Lokasi</span></span>
            <span class="flex items-center gap-1.5 text-sm text-slate-500"><?= ikon('tanggal', 'size-4') ?><span data-salin="tanggal">Tanggal</span></span>
        </span>
    </div>
</aside>
</div>
<?php tampilkan('footer');
