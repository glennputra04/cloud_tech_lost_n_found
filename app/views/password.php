<?php /** Kolom password dengan tombol lihat. @var string $atribut atribut HTML tetap dari kode, bukan dari pengguna */ ?>
<div class="relative">
    <input id="password" name="password" type="password" required <?= $atribut ?> class="isian pr-12">
    <button type="button" data-lihat="password" aria-pressed="false" aria-label="Tampilkan password" class="absolute inset-y-0 right-0 grid w-12 place-items-center rounded-r-xl text-slate-500 hover:text-indigo-700 aria-pressed:text-indigo-700"><?= ikon('mata') ?></button>
</div>
<p data-caps class="mt-1.5 text-sm text-amber-800" hidden>Caps Lock sedang aktif.</p>
