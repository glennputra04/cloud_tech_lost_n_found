<?php /** @var array $hari @var array $jumlah @var array $label
Grafik admin: SVG dari server, ukurannya dalam persen supaya mengikuti lebar layar. CSP melarang atribut style, jadi semua ukuran lewat atribut SVG. */
$isi = ['hilang' => 'fill-red-700', 'ditemukan' => 'fill-green-500', 'diambil' => 'fill-slate-500'];
$kotak = ['hilang' => 'bg-red-700', 'ditemukan' => 'bg-green-500', 'diambil' => 'bg-slate-500'];
$total = array_sum($jumlah);

// Sumbu tegak: angka bulat, paling banyak 4 garis
$tertinggi = max(array_map(fn(array $h) => $h['hilang'] + $h['ditemukan'], $hari));
$langkah = 1;
foreach ([1, 2, 5, 10, 20, 50, 100, 200, 500, 1000, 5000] as $langkah) {
    if ($tertinggi <= $langkah * 4) break;
}
$puncak = max(2, (int) ceil($tertinggi / $langkah)) * $langkah;
$persen = fn(float $n) => round($n * 100, 3) . '%';
$tgl = array_keys($hari);
$pekan = array_sum(array_map(fn(array $h) => $h['hilang'] + $h['ditemukan'], $hari));
?>
<div class="mt-6 grid gap-4 lg:grid-cols-3 lg:grid-rows-[auto_1fr]">
    <section class="panel flex min-w-0 flex-col lg:col-span-2 lg:row-span-2" aria-labelledby="g-hari">
        <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-2">
            <div>
                <h2 id="g-hari" class="font-semibold text-slate-900">Laporan masuk per hari</h2>
                <p class="text-sm text-slate-600"><?= tanggal_id($tgl[0]) ?> sampai <?= tanggal_id(end($tgl)) ?>, total <?= $pekan ?></p>
            </div>
            <ul class="flex gap-4 text-sm text-slate-600">
                <?php foreach (['hilang', 'ditemukan'] as $s): ?><li class="flex items-center gap-2"><span class="size-3 rounded-sm <?= $kotak[$s] ?>"></span><?= NAMA_STATUS[$s] ?></li><?php endforeach ?>
            </ul>
        </div>
        <div class="relative mt-6 flex min-h-60 flex-1 gap-3">
            <svg class="h-auto w-6 shrink-0 overflow-visible fill-slate-500 text-xs tabular-nums" aria-hidden="true">
                <?php for ($n = 0; $n <= $puncak; $n += $langkah): ?><text x="100%" y="<?= $persen(1 - $n / $puncak) ?>" dy=".35em" text-anchor="end"><?= $n ?></text><?php endfor ?>
            </svg>
            <div class="relative min-w-0 flex-1 rounded-lg" data-grafik tabindex="0" role="group" aria-label="Grafik laporan masuk per hari. Pakai panah kiri dan kanan untuk membaca tiap hari.">
                <svg class="absolute inset-0 size-full overflow-visible" aria-hidden="true">
                    <?php for ($n = 0; $n <= $puncak; $n += $langkah): $y = $persen(1 - $n / $puncak) ?><line x1="0" x2="100%" y1="<?= $y ?>" y2="<?= $y ?>" class="<?= $n ? 'stroke-slate-200' : 'stroke-slate-400' ?>"/><?php endfor ?>
                    <?php $lebar = 1 / count($hari); $i = 0;
                    foreach ($hari as $t => $h): $bawah = $h['hilang'] / $puncak; $atas = $h['ditemukan'] / $puncak; $x = $persen(($i + .24) * $lebar); $w = $persen($lebar * .52); ?>
                    <g data-hari="<?= tanggal_id($t) ?>" data-hilang="<?= $h['hilang'] ?>" data-ditemukan="<?= $h['ditemukan'] ?>">
                        <rect x="<?= $persen($i * $lebar) ?>" width="<?= $persen($lebar) ?>" height="100%" class="sorot"/>
                        <g class="tumbuh">
                        <?php if ($bawah): // sudut atas membulat hanya kalau tidak ada balok lain di atasnya ?>
                            <svg x="<?= $x ?>" y="<?= $persen(1 - $bawah) ?>" width="<?= $w ?>" height="<?= $persen($bawah) ?>"><rect width="100%" height="200%" rx="<?= $atas ? 0 : 4 ?>" class="<?= $isi['hilang'] ?>"/></svg>
                        <?php endif; if ($atas): ?>
                            <svg x="<?= $x ?>" y="<?= $persen(1 - $bawah - $atas) ?>" width="<?= $w ?>" height="<?= $persen($atas) ?>"><rect width="100%" height="200%" rx="4" class="<?= $isi['ditemukan'] ?>"/><?php if ($bawah): ?><rect y="100%" width="100%" height="2" transform="translate(0 -2)" class="fill-white"/><?php endif ?></svg>
                        <?php endif ?>
                        </g>
                    </g>
                    <?php $i++; endforeach ?>
                </svg>
                <div class="petunjuk-grafik" data-petunjuk-grafik role="status" hidden></div>
                <?php if (!$pekan): ?><p class="absolute inset-0 grid place-items-center text-sm text-slate-600"><span class="bg-white px-3">Belum ada laporan dalam 14 hari terakhir.</span></p><?php endif ?>
            </div>
        </div>
        <div class="ml-9 mt-2 grid grid-cols-14 text-center text-xs tabular-nums text-slate-500" aria-hidden="true">
            <?php foreach ($tgl as $i => $t): ?><span class="<?= $i === count($tgl) - 1 ? 'font-bold text-slate-900' : '' ?>"><?= (int) substr($t, 8) ?></span><?php endforeach ?>
        </div>
        <details class="mt-4 text-sm">
            <summary class="flex min-h-11 w-fit cursor-pointer items-center font-medium text-indigo-700 hover:underline">Lihat sebagai tabel</summary>
            <table class="mt-1 w-full max-w-md text-left tabular-nums">
                <thead class="text-slate-600"><tr><th class="py-1.5 font-medium">Tanggal</th><th class="py-1.5 text-right font-medium">Hilang</th><th class="py-1.5 text-right font-medium">Ditemukan</th></tr></thead>
                <tbody class="divide-y divide-slate-100"><?php foreach (array_reverse($hari) as $t => $h): ?><tr><td class="py-1.5"><?= tanggal_id($t) ?></td><td class="text-right"><?= $h['hilang'] ?></td><td class="text-right"><?= $h['ditemukan'] ?></td></tr><?php endforeach ?></tbody>
            </table>
        </details>
    </section>

    <section class="panel min-w-0" aria-labelledby="g-status">
        <h2 id="g-status" class="font-semibold text-slate-900">Status laporan</h2>
        <p class="mt-1 flex items-baseline gap-2"><span class="text-5xl font-bold tracking-tight text-slate-900"><?= $total ?></span><span class="text-sm text-slate-600">laporan</span></p>
        <?php if ($total): ?>
        <svg class="melebar mt-4 h-7 w-full" aria-hidden="true">
            <?php $x = 0; $ada = array_filter($jumlah); $terakhir = array_key_last($ada);
            foreach ($ada as $s => $n): $w = $n / $total; $tutup = $s === $terakhir ? 0 : 2; ?>
            <svg x="<?= $persen($x) ?>" width="<?= $persen($w) ?>" height="28">
                <rect width="100%" height="28" rx="4" class="<?= $isi[$s] ?>"/>
                <?php if ($tutup): // celah 2 piksel dengan balok berikutnya ?><rect x="100%" width="2" height="28" transform="translate(-2 0)" class="fill-white"/><?php endif ?>
                <?php if ($w >= .16): ?><text x="8" y="14" dy=".35em" class="text-xs font-semibold <?= $s === 'ditemukan' ? 'fill-green-950' : 'fill-white' ?>"><?= round($w * 100) ?>%</text><?php endif ?>
            </svg>
            <?php $x += $w; endforeach ?>
        </svg>
        <?php endif ?>
        <ul class="-mx-2 mt-3">
            <?php foreach (NAMA_STATUS as $s => $nama): ?>
            <li><button type="button" data-isi-filter="<?= $nama ?>" class="group flex min-h-11 w-full items-center gap-2.5 rounded-lg px-2 text-left text-sm text-slate-700 transition hover:bg-slate-100">
                <span class="size-3 rounded-sm <?= $kotak[$s] ?>"></span><?= $nama ?>
                <span class="ml-auto text-indigo-700 opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100"><?= ikon('filter', 'size-4') ?></span>
                <span class="min-w-6 text-right font-semibold tabular-nums text-slate-900"><?= $jumlah[$s] ?></span>
                <span class="sr-only">laporan. Filter tabel.</span>
            </button></li>
            <?php endforeach ?>
        </ul>
    </section>

    <section class="panel min-w-0" aria-labelledby="g-label">
        <h2 id="g-label" class="font-semibold text-slate-900">Label foto terbanyak</h2>
        <p class="text-sm text-slate-600">Jumlah laporan per label</p>
        <?php if (!$label): ?><p class="mt-4 text-sm text-slate-600">Label muncul setelah ada laporan berfoto.</p><?php endif ?>
        <ol class="-mx-2 mt-3">
            <?php foreach ($label as $nama => $n): ?>
            <li><a href="index.php?q=<?= rawurlencode((string) $nama) ?>#barang" class="group grid min-h-11 grid-cols-[6.5rem_1fr_1.5rem] items-center gap-3 rounded-lg px-2 text-sm transition hover:bg-slate-100">
                <span class="truncate text-slate-700 group-hover:text-indigo-700"><?= e($nama) ?></span>
                <svg class="melebar h-3 w-full" aria-hidden="true"><svg width="<?= $persen($n / max($label)) ?>" height="12"><rect x="-100%" width="200%" height="12" rx="4" class="fill-indigo-600"/></svg></svg>
                <span class="text-right font-semibold tabular-nums text-slate-900"><?= $n ?></span>
            </a></li>
            <?php endforeach ?>
        </ol>
    </section>
</div>
