<?php /** @var string $judul @var string $isi */ ?>
<div class="rounded-3xl bg-indigo-50 px-6 py-16 text-center">
    <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-white text-indigo-600"><?= ikon('cari', 'size-7') ?></span>
    <h2 class="mt-5 text-xl font-bold text-slate-900"><?= e($judul) ?></h2>
    <p class="mt-2 text-slate-600"><?= e($isi) ?></p>
    <a href="index.php" class="tombol-sekunder mt-6">Lihat semua barang</a>
</div>
