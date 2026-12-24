<?php /** @var string $judul */ $p = pengguna(); $kini = basename($_SERVER['SCRIPT_NAME']);
$tautan = fn(string $hal) => 'rounded-lg px-3 py-2 text-sm font-medium ' . ($kini === $hal ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | Lost &amp; Found Kampus</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= aset('app.css') ?>">
    <script src="<?= aset('app.js') ?>" defer></script>
</head>
<body class="flex min-h-screen flex-col bg-slate-50 font-sans text-slate-800 antialiased">
<header class="border-b border-slate-200 bg-white">
    <nav class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-2 gap-y-1 px-4 py-3" aria-label="Navigasi utama">
        <a href="index.php" class="flex w-full items-center gap-2 font-bold text-slate-900 sm:mr-auto sm:w-auto">
            <svg class="size-8 rounded-lg bg-indigo-600 p-1.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m20 20-4.5-4.5"/></svg>
            Lost &amp; Found Kampus
        </a>
        <a href="index.php" class="<?= $tautan('index.php') ?>">Beranda</a>
        <a href="lapor.php" class="<?= $tautan('lapor.php') ?>">Lapor Barang</a>
        <?php if (adalah_admin()): ?><a href="admin.php" class="<?= $tautan('admin.php') ?>">Admin</a><?php endif ?>
        <?php if ($p): ?>
            <form method="post" action="login.php" class="flex items-center gap-2">
                <?= input_csrf() ?>
                <span class="hidden text-sm text-slate-500 md:inline">Halo, <?= e($p['nama']) ?></span>
                <button name="aksi" value="logout" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Logout</button>
            </form>
        <?php else: ?>
            <a href="login.php" class="<?= $tautan('login.php') ?>">Login</a>
        <?php endif ?>
    </nav>
</header>
<main class="mx-auto w-full max-w-6xl flex-1 px-4 py-8">
<?php foreach (ambil_pesan() as $m):
    $warna = ['sukses' => 'border-green-200 bg-green-50 text-green-800', 'gagal' => 'border-red-200 bg-red-50 text-red-800'][$m['jenis']] ?? 'border-indigo-200 bg-indigo-50 text-indigo-800'; ?>
    <p role="status" class="mb-6 rounded-xl border px-4 py-3 text-sm <?= $warna ?>"><?= e($m['isi']) ?></p>
<?php endforeach ?>
