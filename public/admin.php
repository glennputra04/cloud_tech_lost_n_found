<?php
require __DIR__ . '/../app/bootstrap.php';
$saya = wajib_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $aksi = masukan($_POST, 'aksi');
    $barangId = (int) masukan($_POST, 'barang_id');
    if ($aksi === 'setujui' || $aksi === 'tolak') {
        $salah = putuskan_klaim((int) masukan($_POST, 'klaim_id'), $aksi === 'setujui', $saya['id']);
        pesan($salah ? 'gagal' : 'sukses', $salah ?? ($aksi === 'setujui' ? 'Klaim disetujui. Status barang menjadi Sudah diambil.' : 'Klaim ditolak.'));
    } elseif ($aksi === 'ubah_status') {
        ubah_status($barangId, masukan($_POST, 'status') === 'diambil', $saya['id']);
        pesan('sukses', 'Status laporan sudah diubah.');
    } elseif ($aksi === 'hapus') {
        $ok = hapus_barang($barangId);
        pesan($ok ? 'sukses' : 'gagal', $ok ? 'Laporan sudah dihapus.' : 'Laporan tidak ditemukan.');
    }
    alihkan('admin.php');
}
$jumlah = array_replace(array_fill_keys(array_keys(NAMA_STATUS), 0), jumlah_per_status()); // urutannya selalu sama dengan NAMA_STATUS
$klaim = daftar_klaim();

tampilkan('header', ['judul' => 'Admin']);
?>
<h1 class="text-3xl font-bold tracking-tight text-slate-900">Admin</h1>
<?php tampilkan('grafik', ['hari' => laporan_per_hari(), 'jumlah' => $jumlah, 'label' => label_terbanyak()]) ?>

<section class="mt-10">
    <h2 class="judul">Klaim menunggu<?= $klaim ? ' (' . count($klaim) . ')' : '' ?></h2>
    <?php if (!$klaim): ?><p class="panel mt-4 text-sm text-slate-500">Tidak ada klaim yang perlu diperiksa.</p><?php endif ?>
    <?php foreach ($klaim as $k): ?>
    <article class="panel mt-4">
        <p class="text-sm text-slate-600"><strong class="text-slate-900"><?= e($k['pengklaim']) ?></strong> (<?= e($k['email']) ?>) mengklaim
            <a href="detail.php?id=<?= (int) $k['barang_id'] ?>" class="font-medium text-indigo-700 hover:underline"><?= e($k['barang']) ?></a>
            pada <?= tanggal_wib($k['created_at']) ?></p>
        <div class="mt-4 grid gap-3 md:grid-cols-2">
            <div class="rounded-xl bg-amber-50 p-4"><h3 class="text-xs font-semibold text-amber-800">Ciri rahasia dari pelapor</h3><p class="mt-1 whitespace-pre-line text-sm"><?= e($k['ciri_rahasia']) ?></p></div>
            <div class="rounded-xl bg-slate-100 p-4"><h3 class="text-xs font-semibold text-slate-600">Jawaban pengklaim</h3><p class="mt-1 whitespace-pre-line text-sm"><?= e($k['jawaban_ciri']) ?></p></div>
        </div>
        <form method="post" class="mt-4 flex gap-3">
            <?= input_csrf() ?><input type="hidden" name="klaim_id" value="<?= (int) $k['id'] ?>">
            <button name="aksi" value="setujui" class="tombol" data-konfirmasi="Setujui klaim ini? Status barang menjadi Sudah diambil.">Setujui</button>
            <button name="aksi" value="tolak" class="tombol-bahaya" data-konfirmasi="Tolak klaim ini?">Tolak</button>
        </form>
    </article>
    <?php endforeach ?>
</section>

<section class="mt-10 scroll-mt-20" id="semua-laporan">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="judul">Semua laporan</h2>
        <label class="relative w-full max-w-xs text-slate-500 focus-within:text-indigo-600"><?= ikon('filter', 'pointer-events-none absolute left-3.5 top-1/2 size-5 -translate-y-1/2') ?>
            <input type="search" data-filter="tabel-barang" aria-label="Filter laporan" placeholder="Filter nama, lokasi, status" class="isian pl-11"></label>
    </div>
    <div class="mt-4 overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
        <table class="w-full min-w-2xl text-left text-sm">
            <thead class="border-b border-slate-200 text-slate-500"><tr><th class="px-4 py-3 font-medium">Barang</th><th class="px-4 py-3 font-medium">Lokasi</th><th class="px-4 py-3 font-medium">Status</th><th class="px-4 py-3 font-medium">Ubah</th></tr></thead>
            <tbody id="tabel-barang" class="divide-y divide-slate-100">
            <?php foreach (semua_barang() as $b): ?>
                <tr data-teks="<?= e(mb_strtolower($b['nama'] . ' ' . $b['lokasi'] . ' ' . NAMA_STATUS[status_barang($b)])) ?>" class="hover:bg-slate-50">
                    <td class="px-4 py-3"><a href="detail.php?id=<?= (int) $b['id'] ?>" class="font-medium text-slate-900 hover:text-indigo-700"><?= e($b['nama']) ?></a><br><span class="text-slate-500"><?= tanggal_id($b['tanggal']) ?></span></td>
                    <td class="px-4 py-3 text-slate-600"><?= e($b['lokasi']) ?></td>
                    <td class="px-4 py-3"><?= badge($b) ?></td>
                    <td class="px-4 py-3">
                        <form method="post" class="flex items-center gap-2">
                            <?= input_csrf() ?><input type="hidden" name="barang_id" value="<?= (int) $b['id'] ?>">
                            <select name="status" aria-label="Status <?= e($b['nama']) ?>" class="min-h-11 rounded-lg border border-slate-300 bg-white px-2">
                                <option value="aktif"><?= NAMA_STATUS[$b['jenis']] ?></option><option value="diambil" <?= $b['status'] === 'diambil' ? 'selected' : '' ?>><?= NAMA_STATUS['diambil'] ?></option>
                            </select>
                            <button name="aksi" value="ubah_status" class="min-h-11 rounded-lg px-3 font-medium text-indigo-700 hover:bg-indigo-50">Simpan</button>
                            <button name="aksi" value="hapus" class="min-h-11 rounded-lg px-3 font-medium text-red-700 hover:bg-red-50" data-konfirmasi="Hapus laporan <?= e($b['nama']) ?>? Tidak bisa dibatalkan.">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
        <p class="px-4 py-8 text-center text-sm text-slate-500" data-filter-kosong hidden>Tidak ada laporan yang sesuai.</p>
    </div>
</section>
<?php tampilkan('footer');
