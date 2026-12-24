<?php /** @var array $barang */ $skor ??= null; ?>
<a href="detail.php?id=<?= (int) $barang['id'] ?>" class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm hover:border-indigo-300 hover:shadow-md">
    <img src="<?= e($barang['foto_url']) ?>" alt="Foto <?= e($barang['nama']) ?>" loading="lazy" class="aspect-4/3 w-full bg-slate-100 object-cover">
    <div class="flex flex-1 flex-col gap-2 p-4">
        <div class="flex items-start justify-between gap-2">
            <h3 class="font-semibold text-slate-900 group-hover:text-indigo-700"><?= e($barang['nama']) ?></h3>
            <?= badge($barang) ?>
        </div>
        <p class="text-sm text-slate-600"><?= e($barang['lokasi']) ?></p>
        <p class="mt-auto text-sm text-slate-500"><?= tanggal_id($barang['tanggal']) ?></p>
        <?php if ($skor !== null): ?><p class="text-sm font-medium text-indigo-700">Kemiripan <?= round($skor * 100) ?>%</p><?php endif ?>
    </div>
</a>
