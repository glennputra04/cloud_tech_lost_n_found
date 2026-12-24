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
$url = fn(array $ubah) => 'index.php?' . http_build_query(array_filter([...['q' => $kata, 'status' => $status], ...$ubah])) . '#barang';

// Beranda lengkap hanya tampil kalau pengunjung belum mencari atau memfilter.
$beranda = $kata === '' && $status === '' && $halaman === 1;
$sering = ['Tas' => 'tas', 'Kunci' => 'kunci', 'Dompet' => 'dompet', 'HP' => 'hp', 'Headphone' => 'headphone', 'Payung' => 'payung'];

tampilkan('header', ['judul' => 'Beranda', 'penuh' => true]);
?>
<?php if ($beranda): ?>
<section class="hero" data-senter>
    <img src="<?= aset('img/hero.webp') ?>" alt="Ruang baca perpustakaan yang ramai, dilihat dari atas" fetchpriority="high" class="hero-foto">
    <div class="hero-gelap"></div>
    <img src="<?= aset('img/lampu.svg') ?>" alt="" class="hero-foto hero-lampu">
    <div class="hero-tirai"></div>
    <div class="hero-terang" aria-hidden="true"></div>
    <div class="hero-lensa" aria-hidden="true"></div>
    <div class="absolute inset-0 bg-linear-to-t from-indigo-950 via-indigo-950/60 to-transparent lg:bg-linear-to-r"></div>
    <div class="hero-sinar"></div>
    <p class="hero-temuan" data-temuan hidden>Ketemu! Ransel abu-abu</p>
    <div class="relative mx-auto flex min-h-[36rem] max-w-6xl flex-col justify-end px-4 pb-10 pt-40 lg:min-h-[40rem] lg:justify-center lg:py-16">
        <h1 class="max-w-xl text-balance text-4xl font-extrabold leading-[1.05] tracking-tight text-white sm:text-5xl lg:text-6xl"><span class="baris">Barangmu hilang di kampus?</span> <span class="baris [--jeda:.14s]">Cari di sini.</span></h1>
        <p class="muncul mt-5 max-w-lg text-lg text-indigo-100">Laporkan barang yang hilang atau yang kamu temukan. Admin memastikan barangnya kembali ke pemilik yang benar.</p>
        <form method="get" action="index.php#barang" role="search" class="muncul mt-8 flex max-w-xl [--jeda:.38s] gap-2 rounded-2xl bg-white p-2">
            <label class="flex min-w-0 flex-1 items-center gap-2.5 pl-3 text-slate-400"><?= ikon('cari') ?>
                <input type="search" name="q" maxlength="100" aria-label="Cari barang" placeholder="Misalnya: dompet cokelat" class="w-full min-w-0 bg-transparent py-2.5 text-base text-slate-900 outline-none placeholder:text-slate-500">
            </label>
            <button class="tombol">Cari</button>
        </form>
        <div class="muncul mt-5 flex flex-wrap gap-3 [--jeda:.46s]">
            <a href="lapor.php?jenis=hilang" class="tombol-terang">Saya kehilangan</a>
            <a href="lapor.php?jenis=ditemukan" class="tombol-garis">Saya menemukan</a>
        </div>
        <p class="muncul mt-8 max-w-lg text-sm text-indigo-200 [--jeda:.54s]" data-petunjuk>Ada ransel abu-abu di lantai pada foto ini. Bisa menemukannya?</p>
    </div>
</section>

<div class="relative isolate overflow-hidden">
<canvas class="latar" data-latar aria-hidden="true"></canvas>
<section class="mx-auto max-w-6xl px-4 pt-14" aria-labelledby="j-sering">
    <h2 id="j-sering" class="judul">Apa yang kamu cari?</h2>
    <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6" data-cahaya data-gelombang>
        <?php foreach ($sering as $nama => $file): ?>
        <a href="index.php?q=<?= rawurlencode($nama) ?>#barang" class="ubin cahaya group">
            <img src="<?= aset("img/$file.webp") ?>" alt="" loading="lazy" class="size-full object-cover object-[75%_50%] transition duration-500 group-hover:scale-110">
            <span class="absolute inset-x-0 bottom-0 z-10 bg-linear-to-t from-indigo-950/90 to-transparent px-4 pb-3 pt-10 font-semibold text-white"><?= $nama ?></span>
        </a>
        <?php endforeach ?>
    </div>
</section>
<?php else: ?>
<section class="bg-indigo-950">
    <div class="mx-auto max-w-6xl px-4 py-10">
        <h1 class="text-3xl font-bold tracking-tight text-white"><?= $kata === '' ? 'Daftar barang' : 'Hasil pencarian' ?></h1>
        <form method="get" action="index.php" role="search" class="mt-5 flex max-w-xl gap-2 rounded-2xl bg-white p-2">
            <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= $status ?>"><?php endif ?>
            <label class="flex min-w-0 flex-1 items-center gap-2.5 pl-3 text-slate-400"><?= ikon('cari') ?>
                <input type="search" name="q" value="<?= e($kata) ?>" maxlength="100" aria-label="Cari barang" placeholder="Cari nama, deskripsi, atau label" class="w-full min-w-0 bg-transparent py-2.5 text-base text-slate-900 outline-none placeholder:text-slate-500">
            </label>
            <button class="tombol">Cari</button>
        </form>
    </div>
</section>
<?php endif ?>

<section id="barang" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-14" aria-label="Daftar barang">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div data-isi>
            <h2 class="judul"><?= $beranda ? 'Laporan terbaru' : $total . ' barang' ?></h2>
            <?php if ($kata !== ''): ?><p class="mt-1 text-slate-600">untuk &ldquo;<?= e($kata) ?>&rdquo;</p><?php endif ?>
        </div>
        <nav class="flex flex-wrap gap-2" aria-label="Filter status" data-status>
            <?php foreach (['' => 'Semua'] + NAMA_STATUS as $nilai => $nama): ?>
            <a href="<?= e($url(['status' => $nilai])) ?>" <?= $nilai === $status ? 'aria-current="true"' : '' ?> class="pil"><?= $nama ?></a>
            <?php endforeach ?>
        </nav>
    </div>
    <div class="mt-6" data-isi>
    <?php if (!$daftar && $beranda): ?>
        <div class="rounded-3xl bg-indigo-50 px-6 py-14 text-center">
            <h3 class="text-xl font-bold text-slate-900">Belum ada laporan</h3>
            <p class="mt-2 text-slate-600">Kehilangan atau menemukan sesuatu? Laporanmu akan menjadi yang pertama di sini.</p>
            <a href="lapor.php" class="tombol mt-6">Buat laporan</a>
        </div>
    <?php elseif (!$daftar): tampilkan('kosong', ['judul' => 'Barang tidak ditemukan', 'isi' => 'Coba kata kunci lain atau pilih semua status.']); ?>
    <?php else: ?>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" data-gelombang>
            <?php foreach ($daftar as $barang) { tampilkan('kartu', ['barang' => $barang]); } ?>
        </div>
        <?php if ($jumlahHalaman > 1): ?>
        <nav class="mt-10 flex flex-wrap justify-center gap-2" aria-label="Halaman">
            <?php for ($i = 1; $i <= $jumlahHalaman; $i++): ?>
            <a href="<?= e($url(['hal' => $i])) ?>" <?= $i === $halaman ? 'aria-current="page"' : '' ?> class="pil"><?= $i ?></a>
            <?php endfor ?>
        </nav>
        <?php endif ?>
    <?php endif ?>
    </div>
</section>

<?php if ($beranda): ?>
</div>
<section class="relative isolate overflow-hidden bg-indigo-950 text-white" aria-labelledby="j-cocok">
    <canvas class="latar" data-latar aria-hidden="true"></canvas>
    <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-16 lg:grid-cols-[1fr_1.4fr]" data-cocok>
        <div>
            <h2 id="j-cocok" class="text-3xl font-bold leading-tight tracking-tight sm:text-4xl">Fotomu ikut mencari</h2>
            <p class="mt-4 text-indigo-100">Setiap foto dibaca otomatis menjadi label. Laporan hilang dan temuan yang labelnya mirip akan muncul sebagai &ldquo;Mungkin cocok&rdquo;.</p>
            <p class="mt-4 text-indigo-100">Skornya adalah jumlah label yang sama dibagi jumlah semua label yang berbeda. Ganti barang temuannya, atau hidupkan dan matikan labelnya.</p>
            <fieldset class="mt-7">
                <legend class="text-sm font-semibold">Bandingkan dengan temuan lain</legend>
                <div class="mt-3 flex gap-3">
                    <?php
                    $calon = ['tas2' => ['Tas kulit', ['Tas', 'Kulit', 'Gesper', 'Dasi'], 3], 'dompet' => ['Dompet', ['Dompet', 'Kulit', 'Cokelat'], 3], 'payung' => ['Payung', ['Payung', 'Merah', 'Lampu'], 3]];
                    foreach ($calon as $file => [$nama]): ?>
                    <label class="pilih-temuan"><input type="radio" name="temuan" value="<?= $file ?>" <?= $file === 'tas2' ? 'checked' : '' ?> class="sr-only"><img src="<?= aset("img/$file.webp") ?>" alt="<?= $nama ?>" loading="lazy" class="size-full object-cover object-[75%_50%]"></label>
                    <?php endforeach ?>
                </div>
            </fieldset>
        </div>
        <div>
            <div class="grid grid-cols-2 gap-4">
                <?php foreach (['tas' => ['Tas kulit', ['Tas', 'Kulit', 'Tali', 'Buku'], 4]] + $calon as $file => [$nama, $label, $aktif]): $hilang = $file === 'tas'; ?>
                <div data-panel="<?= $hilang ? 'hilang' : $file ?>" <?= $hilang || $file === 'tas2' ? '' : 'hidden' ?>>
                    <div class="relative overflow-hidden rounded-2xl">
                        <img src="<?= aset("img/$file.webp") ?>" alt="Contoh foto barang <?= ($hilang ? 'hilang: ' : 'temuan: ') . strtolower($nama) ?>" loading="lazy" class="aspect-4/3 w-full object-cover">
                        <span class="gelap" aria-hidden="true"></span><span class="garis-pindai" aria-hidden="true"></span>
                    </div>
                    <h3 class="mt-3 text-sm font-semibold"><?= $hilang ? 'Barang hilang' : 'Barang temuan' ?></h3>
                    <div class="mt-2 flex flex-wrap gap-2">
                        <?php foreach ($label as $i => $l): ?><button type="button" class="label-foto" aria-pressed="<?= $i < $aktif ? 'true' : 'false' ?>"><?= $l ?></button><?php endforeach ?>
                    </div>
                </div>
                <?php endforeach ?>
            </div>
            <div class="mt-6 flex items-center gap-5">
                <span class="w-32 text-5xl font-extrabold tabular-nums tracking-tight" data-angka aria-hidden="true">40%</span><output class="sr-only" data-skor>40%</output>
                <div class="flex-1"><div class="h-3 overflow-hidden rounded-full bg-white/15"><div class="batang" data-batang></div></div>
                <p class="mt-2 text-sm text-indigo-200"><span data-hitung>2 label sama dari 5 label berbeda</span>. <span data-arti>Muncul di &ldquo;Mungkin cocok&rdquo;.</span></p></div>
            </div>
            <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-indigo-200">Ini contoh, bukan laporan sungguhan.</p>
                <button type="button" class="tombol-garis" data-pindai hidden>Pindai ulang</button>
            </div>
        </div>
    </div>
</section>

<div class="relative isolate overflow-hidden">
<canvas class="latar" data-latar aria-hidden="true"></canvas>
<section class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-20 lg:grid-cols-[1.4fr_1fr]" aria-labelledby="j-cara">
    <div class="order-last lg:order-first" data-sidang>
        <div class="grid overflow-hidden rounded-3xl border border-slate-200 bg-white sm:grid-cols-[13rem_1fr]">
            <div class="relative">
                <img src="<?= aset('img/dompet.webp') ?>" alt="Contoh barang temuan: dompet cokelat" loading="lazy" class="h-44 w-full object-cover object-[78%_50%] sm:absolute sm:inset-0 sm:h-full">
                <p class="cap" data-cap hidden aria-hidden="true"></p>
            </div>
            <div class="p-6">
                <p class="text-sm text-slate-600">Ciri rahasia dari penemu</p>
                <p class="mt-1 text-lg font-semibold text-slate-900">Ada foto keluarga di saku kiri</p>
                <h3 class="mt-6 text-sm text-slate-600">Jawaban pengklaim</h3>
                <ol class="tumpuk mt-2 grid gap-4">
                    <?php foreach ([
                        ['Ada uang dan beberapa kartu', 'tolak', 'Tolak.', 'Hampir semua dompet berisi itu, jadi ini bisa saja tebakan.'],
                        ['Di saku kiri ada foto keluarga', 'setuju', 'Setujui.', 'Jawabannya hanya bisa diketahui pemiliknya.'],
                        ['Dompet kulit warna cokelat', 'tolak', 'Tolak.', 'Warna dompet terlihat di foto, jadi siapa pun bisa menjawabnya.'],
                    ] as [$jawaban, $benar, $putusan, $alasan]): ?>
                    <li data-benar="<?= $benar ?>">
                        <p class="rounded-xl bg-indigo-50 px-4 py-3 font-medium text-slate-900">&ldquo;<?= $jawaban ?>&rdquo;</p>
                        <p class="mt-3 text-sm text-slate-700" data-alasan><strong data-nilai><?= $putusan ?></strong> <?= $alasan ?></p>
                    </li>
                    <?php endforeach ?>
                    <li data-akhir hidden><p class="text-xl font-bold text-slate-900" data-jumlah></p><p class="mt-2 text-sm text-slate-700">Di web ini, admin yang mengambil keputusan untuk setiap klaim.</p></li>
                </ol>
                <p class="sr-only" aria-live="polite" data-kabar></p>
                <div class="mt-5 flex flex-wrap gap-3" data-aksi hidden>
                    <button type="button" class="tombol" data-putus="setuju">Setujui</button>
                    <button type="button" class="tombol-sekunder" data-putus="tolak">Tolak</button>
                    <button type="button" class="tombol" data-lanjut hidden>Klaim berikutnya</button>
                </div>
            </div>
        </div>
        <p class="mt-3 text-sm text-slate-600">Ini contoh, bukan laporan sungguhan.</p>
    </div>
    <div>
        <h2 id="j-cara" class="judul">Hanya pemilik asli yang bisa mengambil</h2>
        <p class="mt-4 text-slate-600">Saat melapor, kamu menyimpan satu ciri rahasia yang tidak terlihat di foto. Ciri itu tidak pernah tampil di web.</p>
        <p class="mt-4 text-slate-600">Orang yang mengklaim harus menyebutkannya. Admin membandingkan jawabannya sebelum barang diserahkan.</p>
        <p class="mt-4 font-semibold text-slate-900">Coba jadi adminnya: periksa tiga klaim untuk dompet ini.</p>
    </div>
</section>

</div>
<section class="cahaya relative isolate overflow-hidden bg-indigo-950" data-cahaya>
    <img src="<?= aset('img/kampus.webp') ?>" alt="" loading="lazy" class="absolute inset-0 -z-10 size-full object-cover opacity-45">
    <img src="<?= aset('img/kampus.webp') ?>" alt="" loading="lazy" class="ajakan-terang">
    <div class="absolute inset-0 -z-10 bg-linear-to-r from-indigo-950 via-indigo-950/50 to-transparent"></div>
    <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-6 px-4 py-20">
        <h2 class="text-3xl font-bold leading-tight tracking-tight text-white sm:text-4xl">
            <span class="sr-only">Menemukan barang orang lain?</span>
            <span aria-hidden="true">Menemukan <span class="inline-block text-amber-400" data-putar="kunci,dompet,payung,barang">barang</span><br>orang lain?</span> Bantu pemiliknya.
        </h2>
        <a href="lapor.php?jenis=ditemukan" class="tombol-terang">Laporkan barang temuan</a>
    </div>
</section>
<script src="<?= aset('latar.js') ?>" defer></script>
<?php endif ?>
<?php tampilkan('footer');
