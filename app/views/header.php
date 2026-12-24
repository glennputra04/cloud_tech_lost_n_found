<?php /** @var string $judul */ $penuh ??= false; // penuh: isi halaman selebar layar, tanpa bingkai
$p = pengguna(); $kini = basename($_SERVER['SCRIPT_NAME']);
$tautan = fn(string $hal) => 'flex min-h-11 items-center rounded-lg px-3 text-sm font-medium transition ' . ($kini === $hal ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | UniSeek</title>
    <link rel="icon" href="<?= aset('ikon.svg') ?>" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?= aset('app.css') ?>">
    <script src="<?= aset('app.js') ?>" defer></script>
</head>
<body class="flex min-h-screen flex-col bg-white font-sans text-slate-800 antialiased">
<a href="#isi" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Langsung ke isi</a>
<header class="sticky top-0 z-30 border-b border-slate-200 bg-white">
    <nav class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-1 px-4 py-2.5" aria-label="Navigasi utama">
        <a href="index.php" class="mr-auto flex items-center gap-2.5 py-1 font-bold tracking-tight text-slate-900">
            <span class="grid size-9 place-items-center rounded-xl bg-indigo-600 text-white"><?= ikon('cari') ?></span>
            <span class="text-lg">Uni<span class="text-indigo-600">Seek</span></span>
        </a>
        <button type="button" data-menu="menu" aria-expanded="false" aria-controls="menu" aria-label="Menu" class="grid size-11 place-items-center rounded-lg text-slate-700 hover:bg-slate-100 md:hidden"><?= ikon('menu', 'size-6') ?></button>
        <div id="menu" class="hidden w-full flex-col gap-1 pb-2 pt-3 md:flex md:w-auto md:flex-row md:items-center md:p-0">
            <a href="index.php" class="<?= $tautan('index.php') ?>">Beranda</a>
            <a href="lapor.php" class="<?= $tautan('lapor.php') ?>">Lapor barang</a>
            <?php if (adalah_admin()): ?><a href="admin.php" class="<?= $tautan('admin.php') ?>">Admin</a><?php endif ?>
            <?php if ($p): ?>
            <form method="post" action="login.php" class="flex items-center gap-2 border-slate-200 md:ml-2 md:border-l md:pl-3">
                <?= input_csrf() ?>
                <span class="grid size-9 place-items-center rounded-full bg-indigo-100 text-sm font-bold text-indigo-700" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($p['nama'], 0, 1))) ?></span>
                <span class="max-w-32 truncate text-sm font-medium text-slate-700"><?= e($p['nama']) ?></span>
                <button name="aksi" value="logout" class="min-h-11 rounded-lg px-3 text-sm font-medium text-slate-600 hover:bg-slate-100">Logout</button>
            </form>
            <?php else: ?>
            <a href="login.php" class="<?= $tautan('login.php') ?>">Login</a>
            <a href="daftar.php" class="tombol md:ml-1">Daftar</a>
            <?php endif ?>
        </div>
    </nav>
</header>
<div class="pointer-events-none fixed inset-x-4 top-20 z-40 flex flex-col items-center gap-3 sm:left-auto sm:right-6 sm:w-96 sm:items-stretch">
<?php foreach (ambil_pesan() as $m):
    $warna = ['sukses' => 'bg-green-700', 'gagal' => 'bg-red-700'][$m['jenis']] ?? 'bg-slate-800'; ?>
    <div role="status" data-pesan="<?= e($m['jenis']) ?>" class="pesan <?= $warna ?>">
        <p class="flex-1 py-3"><?= e($m['isi']) ?></p>
        <button type="button" aria-label="Tutup pesan" class="grid size-11 place-items-center rounded-lg hover:bg-white/15"><?= ikon('tutup') ?></button>
    </div>
<?php endforeach ?>
</div>
<main id="isi" class="w-full flex-1 <?= $penuh ? '' : 'mx-auto max-w-6xl px-4 py-10' ?>">
