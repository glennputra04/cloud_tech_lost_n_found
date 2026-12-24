<?php
declare(strict_types=1);

/**
 * Skor Jaccard = jumlah label yang sama / jumlah semua label unik.
 * Contoh: {Bag, Blue} dan {Bag, Red} -> 1 / 3 = 0,33.
 */
function jaccard(array $a, array $b): float
{
    $a = array_unique(array_map('mb_strtolower', $a));
    $b = array_unique(array_map('mb_strtolower', $b));
    $gabungan = count(array_unique([...$a, ...$b]));
    return $gabungan === 0 ? 0.0 : count(array_intersect($a, $b)) / $gabungan;
}

/** Barang paling mirip dari $calon. Skor 0 tidak ikut. Hasil: [['barang' => ..., 'skor' => ...], ...] */
function paling_cocok(array $barang, array $calon, int $maks = 3): array
{
    $hasil = [];
    foreach ($calon as $c) {
        $skor = jaccard($barang['label'], $c['label']);
        if ($skor > 0) {
            $hasil[] = ['barang' => $c, 'skor' => $skor];
        }
    }
    usort($hasil, fn($x, $y) => [$y['skor'], $y['barang']['id']] <=> [$x['skor'], $x['barang']['id']]);
    return array_slice($hasil, 0, $maks);
}
