<?php /** @var array $barang */ $skor ??= null; ?>
<a href="detail.php?id=<?= (int) $barang['id'] ?>" class="kartu group">
    <div class="relative overflow-hidden">
        <img src="<?= e($barang['foto_url']) ?>" alt="Foto <?= e($barang['nama']) ?>" loading="lazy" class="aspect-4/3 w-full bg-slate-100 object-cover transition duration-500 group-hover:scale-105">
        <span class="absolute left-3 top-3"><?= badge($barang) ?></span>
    </div>
    <div class="flex flex-1 flex-col gap-2 p-4">
        <h3 class="break-words text-base font-semibold text-slate-900 group-hover:text-indigo-700"><?= e($barang['nama']) ?></h3>
        <span class="flex items-start gap-1.5 text-sm text-slate-600"><?= ikon('lokasi', 'mt-0.5 size-4') ?><?= e($barang['lokasi']) ?></span>
        <span class="mt-auto flex items-center gap-1.5 text-sm text-slate-500"><?= ikon('tanggal', 'size-4') ?><?= tanggal_id($barang['tanggal']) ?></span>
        <?php if ($skor !== null): ?><span class="text-sm font-semibold text-indigo-700">Kemiripan <?= round($skor * 100) ?>%</span><?php endif ?>
    </div>
</a>
