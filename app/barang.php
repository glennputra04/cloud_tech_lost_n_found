<?php
declare(strict_types=1);

// Kolom yang aman untuk umum. ciri_rahasia sengaja tidak ada di sini.
const KOLOM_BARANG = 'i.id, i.user_id, i.jenis, i.status, i.nama, i.deskripsi, i.lokasi, i.tanggal, i.foto_key, u.nama AS pelapor';

/** Tambahkan label dan alamat foto ke setiap barang. */
function lengkapi(array $daftar): array
{
    if (!$daftar) {
        return [];
    }
    $id = array_column($daftar, 'id');
    $q = db()->prepare('SELECT item_id, label FROM item_labels WHERE item_id IN ('
        . implode(',', array_fill(0, count($id), '?')) . ') ORDER BY confidence DESC, label');
    $q->execute($id);
    $label = $q->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
    return array_map(fn(array $b) => $b + [
        'label'    => $label[$b['id']] ?? [],
        'foto_url' => foto_url($b['foto_key']),
    ], $daftar);
}

/** @return array{0: array, 1: int} barang pada halaman ini dan jumlah seluruh hasil */
function cari_barang(string $kata, string $status, int $halaman): array
{
    $syarat = ['1 = 1'];
    $isi = [];
    if ($status === 'diambil') {
        $syarat[] = "i.status = 'diambil'";
    } elseif ($status !== '') {
        $syarat[] = "i.status = 'aktif' AND i.jenis = ?";
        $isi[] = $status;
    }
    if ($kata !== '') {
        // Tanda % dan _ dari pengguna dicari apa adanya, bukan sebagai wildcard.
        $pola = '%' . addcslashes($kata, '%_\\') . '%';
        $syarat[] = '(i.nama LIKE ? OR i.deskripsi LIKE ?
            OR EXISTS (SELECT 1 FROM item_labels l WHERE l.item_id = i.id AND l.label LIKE ?))';
        array_push($isi, $pola, $pola, $pola);
    }
    $dari = 'FROM items i JOIN users u ON u.id = i.user_id WHERE ' . implode(' AND ', $syarat);

    $q = db()->prepare("SELECT COUNT(*) $dari");
    $q->execute($isi);
    $total = (int) $q->fetchColumn();

    $lewati = ($halaman - 1) * PER_HALAMAN;
    $q = db()->prepare('SELECT ' . KOLOM_BARANG . " $dari ORDER BY i.id DESC LIMIT " . PER_HALAMAN . " OFFSET $lewati");
    $q->execute($isi);
    return [lengkapi($q->fetchAll()), $total];
}

function ambil_barang(int $id): ?array
{
    $q = db()->prepare('SELECT ' . KOLOM_BARANG . ' FROM items i JOIN users u ON u.id = i.user_id WHERE i.id = ?');
    $q->execute([$id]);
    return lengkapi($q->fetchAll())[0] ?? null;
}

/** Semua laporan untuk tabel admin, terbaru dulu. */
function semua_barang(): array
{
    return db()->query('SELECT id, jenis, status, nama, lokasi, tanggal FROM items ORDER BY id DESC')->fetchAll();
}

/** Tiga barang lawan jenis yang masih aktif dengan skor Jaccard tertinggi. */
function barang_cocok(array $barang): array
{
    if (!$barang['label']) {
        return [];
    }
    // Barang tanpa satu pun label yang sama pasti berskor 0, jadi tidak perlu diambil.
    $tanda = implode(',', array_fill(0, count($barang['label']), '?'));
    $q = db()->prepare('SELECT ' . KOLOM_BARANG . " FROM items i JOIN users u ON u.id = i.user_id
        WHERE i.status = 'aktif' AND i.jenis <> ?
          AND EXISTS (SELECT 1 FROM item_labels l WHERE l.item_id = i.id AND l.label IN ($tanda))");
    $q->execute([$barang['jenis'], ...$barang['label']]);
    return paling_cocok($barang, lengkapi($q->fetchAll()));
}

function jumlah_per_status(): array
{
    $jumlah = db()->query("SELECT IF(status = 'diambil', 'diambil', jenis) AS s, COUNT(*) FROM items GROUP BY s")
        ->fetchAll(PDO::FETCH_KEY_PAIR);
    return array_map('intval', $jumlah + ['hilang' => 0, 'ditemukan' => 0, 'diambil' => 0]);
}

/** Laporan masuk per tanggal WIB, termasuk hari tanpa laporan. @return array<string, array{hilang: int, ditemukan: int}> */
function laporan_per_hari(int $hari = 14): array
{
    $wib = new DateTimeZone('Asia/Jakarta');
    $awal = new DateTimeImmutable('today -' . ($hari - 1) . ' days', $wib);
    $hasil = [];
    for ($i = 0; $i < $hari; $i++) {
        $hasil[$awal->modify("+$i days")->format('Y-m-d')] = ['hilang' => 0, 'ditemukan' => 0];
    }
    $q = db()->prepare('SELECT DATE(created_at + INTERVAL 7 HOUR) AS tgl, jenis, COUNT(*) AS n FROM items WHERE created_at >= ? GROUP BY tgl, jenis');
    $q->execute([$awal->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s')]);
    foreach ($q as $b) {
        if (isset($hasil[$b['tgl']])) {
            $hasil[$b['tgl']][$b['jenis']] = (int) $b['n'];
        }
    }
    return $hasil;
}

/** Label foto yang paling sering muncul. @return array<string, int> */
function label_terbanyak(int $maks = 5): array
{
    return array_map('intval', db()->query("SELECT label, COUNT(*) AS n FROM item_labels GROUP BY label ORDER BY n DESC, label LIMIT $maks")
        ->fetchAll(PDO::FETCH_KEY_PAIR));
}

// ---- Membuat dan mengubah laporan ----

/** Baca dan periksa isian form lapor. @return array{0: array, 1: string[]} data dan pesan error */
function periksa_laporan(array $post): array
{
    $d = [];
    foreach (['jenis', 'nama', 'deskripsi', 'lokasi', 'tanggal', 'ciri_rahasia'] as $k) {
        $d[$k] = masukan($post, $k);
    }
    $error = [];
    if (!in_array($d['jenis'], ['hilang', 'ditemukan'], true)) {
        $error[] = 'Pilih jenis laporan.';
    }
    $batas = ['nama' => ['Nama barang', 120], 'deskripsi' => ['Deskripsi', 2000], 'lokasi' => ['Lokasi', 150], 'ciri_rahasia' => ['Ciri rahasia', 1000]];
    foreach ($batas as $k => [$judul, $maks]) {
        if ($d[$k] === '') {
            $error[] = "$judul wajib diisi.";
        } elseif (mb_strlen($d[$k]) > $maks) {
            $error[] = "$judul maksimal $maks karakter.";
        }
    }
    $t = DateTimeImmutable::createFromFormat('!Y-m-d', $d['tanggal']);
    if (!$t || $t->format('Y-m-d') !== $d['tanggal'] || $t->format('Y') < 2000) {
        $error[] = 'Tanggal tidak benar.';
    } elseif ($t > new DateTimeImmutable('today')) {
        $error[] = 'Tanggal tidak boleh di masa depan.';
    }
    return [$d, $error];
}

/** Periksa isi file yang sebenarnya, bukan hanya nama atau tipe yang dikirim browser. Hasil: pesan error atau null. */
function periksa_foto(?array $file): ?string
{
    $kode = is_int($file['error'] ?? null) ? $file['error'] : UPLOAD_ERR_NO_FILE;
    if ($kode === UPLOAD_ERR_NO_FILE) {
        return 'Foto wajib diisi.';
    }
    if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE || ($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return 'Ukuran foto maksimal 5 MB.';
    }
    if ($kode !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'Foto gagal dikirim. Coba lagi.';
    }
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
        return 'Foto harus JPG atau PNG.';
    }
    return $info[0] * $info[1] > PIKSEL_FOTO_MAKS ? 'Resolusi foto terlalu besar, maksimal 40 megapiksel.' : null;
}

function simpan_laporan(int $userId, array $d, string $fotoKey): int
{
    db()->prepare('INSERT INTO items (user_id, jenis, nama, deskripsi, lokasi, tanggal, ciri_rahasia, foto_key) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$userId, $d['jenis'], $d['nama'], $d['deskripsi'], $d['lokasi'], $d['tanggal'], $d['ciri_rahasia'], $fotoKey]);
    return (int) db()->lastInsertId();
}

/** Hanya pelapor barang hilang yang masih aktif yang bisa menandai barangnya sudah kembali. */
function tandai_kembali(int $barangId, int $userId): bool
{
    $q = db()->prepare("UPDATE items SET status = 'diambil' WHERE id = ? AND user_id = ? AND jenis = 'hilang' AND status = 'aktif'");
    $q->execute([$barangId, $userId]);
    return $q->rowCount() === 1;
}

/** Admin mengaktifkan lagi laporan, atau menandainya sudah diambil (klaim yang masih menunggu ikut ditolak). */
function ubah_status(int $barangId, bool $diambil, int $adminId): void
{
    db()->beginTransaction();
    db()->prepare('UPDATE items SET status = ? WHERE id = ?')->execute([$diambil ? 'diambil' : 'aktif', $barangId]);
    if ($diambil) {
        tolak_sisa_klaim($barangId, $adminId);
    }
    db()->commit();
}

/** Label dan klaimnya ikut terhapus lewat ON DELETE CASCADE. Fotonya dihapus dari S3. */
function hapus_barang(int $barangId): bool
{
    $q = db()->prepare('SELECT foto_key FROM items WHERE id = ?');
    $q->execute([$barangId]);
    $barang = $q->fetch();
    $q = db()->prepare('DELETE FROM items WHERE id = ?');
    $q->execute([$barangId]);
    if ($q->rowCount() !== 1) {
        return false;
    }
    hapus_foto($barang['foto_key']);
    return true;
}
