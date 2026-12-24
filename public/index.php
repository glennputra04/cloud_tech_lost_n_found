<?php
require __DIR__ . '/../app/bootstrap.php';

$kata = mb_substr(masukan($_GET, 'q'), 0, 100);
$status = masukan($_GET, 'status');
$status = isset(NAMA_STATUS[$status]) ? $status : '';
$halaman = max(1, (int) masukan($_GET, 'hal'));

[$daftar, $total] = cari_barang($kata, $status, $halaman);
$jumlahHalaman = max(1, (int) ceil($total / PER_HALAMAN));
if ($halaman > $jumlahHalaman) {
    [$daftar] = cari_barang($kata, $status, $halaman = $jumlahHalaman);
}
$url = fn(array $ubah) => 'index.php?' . http_build_query(array_filter([...['q' => $kata, 'status' => $status], ...$ubah]));

tampilkan('header', ['judul' => 'Beranda']);
?>
<section class="rounded-2xl bg-indigo-600 px-6 py-10 text-white sm:px-10">
    <h1 class="max-w-2xl text-balance text-3xl font-bold tracking-tight sm:text-4xl">Kehilangan barang di kampus? Cari di sini.</h1>
    <p class="mt-3 max-w-xl text-indigo-100">Laporkan barang yang hilang atau yang kamu temukan. Pemiliknya bisa mengajukan klaim, lalu admin memeriksanya.</p>
    <div class="mt-6 flex flex-wrap gap-3">
        <a href="lapor.php?jenis=hilang" class="rounded-xl bg-white px-5 py-3 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Saya Kehilangan</a>
        <a href="lapor.php?jenis=ditemukan" class="rounded-xl border border-indigo-300 px-5 py-3 text-sm font-semibold hover:bg-indigo-500">Saya Menemukan</a>
    </div>
</section>

<form method="get" action="index.php" role="search" class="mt-8 flex flex-col gap-3 sm:flex-row">
    <input type="search" name="q" value="<?= e($kata) ?>" maxlength="100" aria-label="Cari barang" placeholder="Cari nama, deskripsi, atau label" class="isian sm:flex-1">
    <select name="status" aria-label="Filter status" class="isian sm:w-48">
        <option value="">Semua status</option>
        <?php foreach (NAMA_STATUS as $nilai => $nama): ?>
            <option value="<?= $nilai ?>" <?= $nilai === $status ? 'selected' : '' ?>><?= $nama ?></option>
        <?php endforeach ?>
    </select>
    <button class="tombol">Cari</button>
</form>

<section class="mt-8" aria-label="Daftar barang">
<?php if (!$daftar): ?>
    <?php if ($kata === '' && $status === ''): ?>
    <p class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center text-sm text-slate-500">Belum ada laporan. Jadilah yang pertama melapor.</p>
    <?php else: tampilkan('kosong', ['judul' => 'Barang tidak ditemukan', 'isi' => 'Coba kata kunci lain atau pilih semua status.']); endif ?>
<?php else: ?>
    <p class="mb-4 text-sm text-slate-500"><?= $total ?> barang</p>
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        <?php foreach ($daftar as $barang) { tampilkan('kartu', ['barang' => $barang]); } ?>
    </div>
    <?php if ($jumlahHalaman > 1): ?>
    <nav class="mt-8 flex justify-center gap-2" aria-label="Halaman">
        <?php for ($i = 1; $i <= $jumlahHalaman; $i++): ?>
            <a href="<?= e($url(['hal' => $i])) ?>" <?= $i === $halaman ? 'aria-current="page"' : '' ?>
               class="grid size-10 place-items-center rounded-lg text-sm font-medium <?= $i === $halaman ? 'bg-indigo-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' ?>"><?= $i ?></a>
        <?php endfor ?>
    </nav>
    <?php endif ?>
<?php endif ?>
</section>
<?php tampilkan('footer');
