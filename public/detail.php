<?php
require __DIR__ . '/../app/bootstrap.php';

$barang = ambil_barang((int) masukan($_GET, 'id'));
if (!$barang) {
    gagal(404, 'Barang tidak ditemukan', 'Laporannya mungkin sudah dihapus.');
}
$sayaPelapor = (pengguna()['id'] ?? null) === $barang['user_id'];
$status = status_barang($barang);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $saya = wajib_login();
    cek_csrf();
    $aksi = masukan($_POST, 'aksi');
    if ($aksi === 'klaim') {
        $salah = ajukan_klaim($barang, $saya['id'], masukan($_POST, 'jawaban'));
        pesan($salah ? 'gagal' : 'sukses', $salah ?? 'Klaimmu sudah terkirim dan menunggu pemeriksaan admin.');
    } elseif ($aksi === 'kembali') {
        $ok = tandai_kembali($barang['id'], $saya['id']);
        pesan($ok ? 'sukses' : 'gagal', $ok ? 'Senang barangmu sudah kembali.' : 'Laporan ini tidak bisa kamu ubah.');
    }
    alihkan('detail.php?id=' . $barang['id']);
}
$klaimku = pengguna() ? klaim_saya($barang['id'], pengguna()['id']) : null;
$cocok = barang_cocok($barang);

tampilkan('header', ['judul' => $barang['nama']]);
?>
<div class="flex flex-wrap items-center justify-between gap-3">
    <a href="index.php#barang" class="tautan text-sm">Kembali ke daftar barang</a>
    <button type="button" class="pil" data-salin-tautan><?= ikon('tautan', 'size-4') ?><span>Salin tautan</span></button>
</div>
<div class="mt-5 grid items-start gap-10 lg:grid-cols-[1.15fr_1fr]">
    <button type="button" data-perbesar aria-label="Perbesar foto" class="group block cursor-zoom-in overflow-hidden rounded-3xl bg-slate-100 lg:sticky lg:top-24">
        <img src="<?= e($barang['foto_url']) ?>" alt="Foto <?= e($barang['nama']) ?>" class="max-h-[34rem] min-h-64 w-full object-contain transition duration-500 group-hover:scale-[1.02]">
    </button>
    <div>
        <?= badge($barang) ?>
        <h1 class="mt-4 break-words text-3xl font-bold leading-tight tracking-tight text-slate-900 sm:text-4xl"><?= e($barang['nama']) ?></h1>
        <p class="mt-4 whitespace-pre-line break-words text-slate-600"><?= e($barang['deskripsi']) ?></p>
        <dl class="mt-6 grid grid-cols-[auto_1fr] gap-x-6 gap-y-2.5 text-sm">
            <dt class="text-slate-500">Lokasi</dt><dd class="font-medium"><?= e($barang['lokasi']) ?></dd>
            <dt class="text-slate-500">Tanggal</dt><dd class="font-medium"><?= tanggal_id($barang['tanggal']) ?></dd>
            <dt class="text-slate-500">Pelapor</dt><dd class="font-medium"><?= e($barang['pelapor']) ?></dd>
            <?php if ($barang['label']): ?>
            <dt class="text-slate-500">Label foto</dt>
            <dd class="flex flex-wrap gap-1.5"><?php foreach ($barang['label'] as $l): ?><span class="rounded-md bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700"><?= e($l) ?></span><?php endforeach ?></dd>
            <?php endif ?>
        </dl>

        <?php if ($klaimku): ?>
            <p class="panel mt-6 text-sm text-slate-600"><?= [
                'menunggu'  => 'Klaimmu sedang menunggu pemeriksaan admin.',
                'disetujui' => 'Klaimmu disetujui. Silakan ambil barangnya lewat admin.',
                'ditolak'   => 'Klaimmu ditolak karena cirinya tidak cocok atau barangnya sudah diambil.',
            ][$klaimku] ?></p>
        <?php elseif ($status === 'diambil'): ?>
            <p class="panel mt-6 text-sm text-slate-600">Barang ini sudah kembali ke pemiliknya.</p>
        <?php elseif ($status === 'hilang' && $sayaPelapor): ?>
            <form method="post" class="panel mt-6">
                <?= input_csrf() ?>
                <p class="mb-3 text-sm text-slate-600">Barangmu sudah ketemu? Tandai supaya orang lain berhenti mencari.</p>
                <button name="aksi" value="kembali" class="tombol" data-konfirmasi="Tandai barang ini sudah kembali?">Barang saya sudah kembali</button>
            </form>
        <?php elseif ($status === 'ditemukan' && $sayaPelapor): ?>
            <p class="panel mt-6 text-sm text-slate-600">Ini laporanmu. Admin akan memeriksa klaim yang masuk.</p>
        <?php elseif ($status === 'ditemukan'): ?>
            <section class="panel mt-6">
                <h2 class="font-semibold text-slate-900">Ini barangmu?</h2>
                <?php if (pengguna()): ?>
                <form method="post" class="mt-3 space-y-3">
                    <?= input_csrf() ?>
                    <label for="jawaban" class="label">Sebutkan ciri barang yang tidak terlihat di foto</label>
                    <textarea id="jawaban" name="jawaban" required maxlength="1000" rows="3" aria-describedby="p-jawaban" class="isian"></textarea>
                    <p id="p-jawaban" class="petunjuk">Kamu hanya bisa mengajukan satu klaim untuk barang ini, jadi tulis selengkap mungkin.</p>
                    <button name="aksi" value="klaim" class="tombol">Ajukan klaim</button>
                </form>
                <?php else: ?>
                <p class="mt-1 text-sm text-slate-600">Login dulu untuk mengajukan klaim.</p>
                <a href="login.php?kembali=<?= rawurlencode('detail.php?id=' . $barang['id']) ?>" class="tombol mt-4">Login untuk klaim</a>
                <?php endif ?>
            </section>
        <?php endif ?>
    </div>
</div>

<?php if ($cocok && $status !== 'diambil'): ?>
<section class="mt-12">
    <h2 class="judul">Mungkin cocok</h2>
    <p class="mt-1 text-slate-600">Laporan <?= $barang['jenis'] === 'hilang' ? 'barang temuan' : 'barang hilang' ?> dengan label foto yang mirip.</p>
    <div class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        <?php foreach ($cocok as $c) { tampilkan('kartu', $c); } ?>
    </div>
</section>
<?php endif ?>
<dialog id="foto-besar" class="dialog max-h-[92vh] max-w-[94vw] bg-transparent" aria-label="Foto ukuran besar"></dialog>
<?php tampilkan('footer');
