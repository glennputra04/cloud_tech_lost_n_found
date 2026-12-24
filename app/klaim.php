<?php
declare(strict_types=1);

/** Hasil: pesan error, atau null kalau klaim tersimpan. */
function ajukan_klaim(array $barang, int $userId, string $jawaban): ?string
{
    if ($barang['jenis'] !== 'ditemukan' || $barang['status'] !== 'aktif') {
        return 'Barang ini tidak bisa diklaim.';
    }
    if ((int) $barang['user_id'] === $userId) {
        return 'Kamu tidak bisa mengklaim barang yang kamu laporkan sendiri.';
    }
    if ($jawaban === '' || mb_strlen($jawaban) > 1000) {
        return 'Ciri barang wajib diisi, maksimal 1000 karakter.';
    }
    try {
        db()->prepare('INSERT INTO claims (item_id, user_id, jawaban_ciri) VALUES (?, ?, ?)')
            ->execute([$barang['id'], $userId, $jawaban]);
    } catch (PDOException $err) {
        if (data_ganda($err)) {
            return 'Kamu sudah pernah mengklaim barang ini.';
        }
        throw $err;
    }
    return null;
}

/** Status klaim pengguna untuk satu barang, atau null kalau belum pernah. */
function klaim_saya(int $barangId, int $userId): ?string
{
    $q = db()->prepare('SELECT status FROM claims WHERE item_id = ? AND user_id = ?');
    $q->execute([$barangId, $userId]);
    return $q->fetchColumn() ?: null;
}

/** Klaim yang menunggu keputusan, terlama dulu. Hanya untuk admin karena memuat ciri rahasia. */
function daftar_klaim(): array
{
    return db()->query("SELECT c.id, c.jawaban_ciri, c.created_at, u.nama AS pengklaim, u.email,
            i.id AS barang_id, i.nama AS barang, i.ciri_rahasia
        FROM claims c JOIN users u ON u.id = c.user_id JOIN items i ON i.id = c.item_id
        WHERE c.status = 'menunggu' ORDER BY c.id")->fetchAll();
}

/** Setujui atau tolak klaim. Hasil: pesan error, atau null kalau berhasil. */
function putuskan_klaim(int $klaimId, bool $setuju, int $adminId): ?string
{
    // Transaksi + FOR UPDATE: dua admin tidak bisa menyetujui dua klaim untuk barang yang sama.
    db()->beginTransaction();
    $q = db()->prepare('SELECT c.status, c.item_id, i.status AS status_barang
        FROM claims c JOIN items i ON i.id = c.item_id WHERE c.id = ? FOR UPDATE');
    $q->execute([$klaimId]);
    $k = $q->fetch();
    if (!$k || $k['status'] !== 'menunggu' || ($setuju && $k['status_barang'] !== 'aktif')) {
        db()->rollBack();
        return 'Klaim ini sudah diputuskan atau barangnya sudah diambil.';
    }
    db()->prepare('UPDATE claims SET status = ?, admin_id = ?, diputus_pada = UTC_TIMESTAMP() WHERE id = ?')
        ->execute([$setuju ? 'disetujui' : 'ditolak', $adminId, $klaimId]);
    if ($setuju) {
        db()->prepare("UPDATE items SET status = 'diambil' WHERE id = ?")->execute([$k['item_id']]);
        tolak_sisa_klaim((int) $k['item_id'], $adminId);
    }
    db()->commit();
    return null;
}

function tolak_sisa_klaim(int $barangId, int $adminId): void
{
    db()->prepare("UPDATE claims SET status = 'ditolak', admin_id = ?, diputus_pada = UTC_TIMESTAMP()
        WHERE item_id = ? AND status = 'menunggu'")->execute([$adminId, $barangId]);
}
