</main>
<div class="loker" tabindex="0" role="region" aria-label="Rak loker, bisa digeser ke samping">
    <img src="<?= aset('loker.svg') ?>" alt="Ilustrasi rak loker berisi barang temuan seperti ransel, helm, dan kunci" draggable="false" class="block h-44 w-auto min-w-full max-w-none object-cover sm:h-57">
</div>
<footer class="bg-indigo-950 text-indigo-200">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-8 gap-y-3 px-4 py-8 text-sm">
        <span class="font-semibold text-white">Lost &amp; Found Kampus</span>
        <span>Dilayani oleh server <strong class="font-medium text-white"><?= e(gethostname() ?: 'tidak diketahui') ?></strong></span>
    </div>
</footer>
<dialog id="konfirmasi" class="dialog w-[min(26rem,calc(100vw-2rem))] p-6" aria-labelledby="konfirmasi-isi">
    <p id="konfirmasi-isi" class="font-medium text-slate-900"></p>
    <form method="dialog" class="mt-6 flex justify-end gap-3">
        <button value="" class="tombol-sekunder">Batal</button><button value="ya" class="tombol">Ya, lanjutkan</button>
    </form>
</dialog>
</body>
</html>
