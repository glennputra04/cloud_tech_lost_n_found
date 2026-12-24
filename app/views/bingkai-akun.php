<?php /** Foto di samping form login dan daftar. @var string $gambar @var string $kalimat */ ?>
<div class="relative hidden overflow-hidden bg-indigo-950 lg:block">
    <img src="<?= aset("img/$gambar") ?>" alt="" class="bingkai-foto absolute inset-0 size-full object-cover">
    <div class="absolute inset-0 bg-linear-to-t from-indigo-950 via-indigo-950/30 to-transparent"></div>
    <p class="muncul absolute inset-x-10 bottom-10 max-w-md text-balance text-3xl font-bold leading-tight tracking-tight text-white"><?= e($kalimat) ?></p>
</div>
