<?php
// Foto: diperkecil, disimpan di S3 privat, dibaca Rekognition, ditampilkan lewat presigned URL.
// Tidak ada access key di sini. SDK mengambil izin sementara dari LabInstanceProfile milik EC2.
declare(strict_types=1);

use Aws\Rekognition\RekognitionClient;
use Aws\S3\S3Client;

const SISI_FOTO_MAKS = 1600;            // piksel
const PIKSEL_FOTO_MAKS = 40_000_000;    // batas supaya memori EC2 micro tidak habis
const MASA_URL_FOTO = '+60 minutes';
const LABEL_MAKS = 10;                  // hemat batas Rekognition di Learner Lab
const YAKIN_MIN = 80;                   // persen

// Label latar, orang, atau warna saja, bukan barangnya. Kalau ikut dihitung, skor Jaccard jadi menyesatkan.
const KATEGORI_DIABAIKAN = ['Person Description', 'Buildings and Architecture', 'Nature and Outdoors',
    'Furniture and Furnishings', 'Expressions and Emotions', 'Actions', 'Events and Attractions', 'Popular Landmarks',
    'Colors and Visual Composition'];
const LABEL_DIABAIKAN = ['Person', 'Home Decor', 'Living Room', 'Indoors', 'Interior Design', 'Floor', 'Flooring',
    'Wood', 'Hardwood', 'Table', 'Desk', 'Couch', 'Chair', 'Furniture', 'Room', 'Hand', 'Finger', 'Body Part'];

/** Pengaturan yang sama untuk semua layanan AWS. */
function opsi_aws(int $batasDetik): array
{
    return (konfigurasi()['aws'] ?? []) + [
        'region'  => konfigurasi()['region'],
        'version' => 'latest',
        'retries' => 1,
        'http'    => ['connect_timeout' => 3, 'timeout' => $batasDetik],
    ];
}

function s3(): S3Client
{
    static $s3 = null;
    return $s3 ??= new S3Client(opsi_aws(20));
}

/**
 * Ubah foto menjadi JPG baru yang lebih kecil. Karena digambar ulang, data tersembunyi
 * seperti lokasi GPS dan kode yang disisipkan ikut hilang. Hasil: isi JPG, atau null kalau file rusak.
 */
function olah_foto(string $file): ?string
{
    ini_set('memory_limit', '320M');
    $asli = @imagecreatefromstring((string) file_get_contents($file));
    if (!$asli) {
        return null;
    }
    [$l, $t] = [imagesx($asli), imagesy($asli)];
    $skala = min(1, SISI_FOTO_MAKS / max($l, $t));
    [$lb, $tb] = [max(1, (int) round($l * $skala)), max(1, (int) round($t * $skala))];
    $baru = imagecreatetruecolor($lb, $tb);
    imagefill($baru, 0, 0, imagecolorallocate($baru, 255, 255, 255)); // latar putih untuk PNG transparan
    imagecopyresampled($baru, $asli, 0, 0, 0, 0, $lb, $tb, $l, $t);
    unset($asli);

    // Foto HP sering disimpan miring, dan arah aslinya hanya dicatat di EXIF.
    $arah = @exif_read_data($file)['Orientation'] ?? 1;
    if (in_array($arah, [2, 4, 5, 7], true)) {
        imageflip($baru, $arah === 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
    }
    $putar = [3 => 180, 5 => 90, 6 => 270, 7 => 270, 8 => 90][$arah] ?? 0;
    if ($putar) {
        $baru = imagerotate($baru, $putar, 0);
    }
    ob_start();
    imagejpeg($baru, null, 82);
    return ob_get_clean() ?: null;
}

/** Simpan ke S3 dengan nama acak. Hasil: key objek. */
function unggah_foto(string $jpg): string
{
    $key = 'foto/' . bin2hex(random_bytes(16)) . '.jpg';
    s3()->putObject([
        'Bucket'       => konfigurasi()['bucket'],
        'Key'          => $key,
        'Body'         => $jpg,
        'ContentType'  => 'image/jpeg',
        'CacheControl' => 'private, max-age=3600',
    ]);
    return $key;
}

/** Gagal menghapus foto tidak boleh menggagalkan halaman, cukup dicatat di log. */
function hapus_foto(?string $key): void
{
    if ($key === null) {
        return;
    }
    try {
        s3()->deleteObject(['Bucket' => konfigurasi()['bucket'], 'Key' => $key]);
    } catch (Throwable $err) {
        error_log("Foto $key gagal dihapus: " . $err->getMessage());
    }
}

/** Alamat sementara. Bucket tetap privat, dan alamat ini mati setelah 60 menit. */
function foto_url(?string $key): string
{
    if ($key === null) {
        return 'assets/tanpa-foto.svg';
    }
    $perintah = s3()->getCommand('GetObject', ['Bucket' => konfigurasi()['bucket'], 'Key' => $key]);
    return (string) s3()->createPresignedRequest($perintah, MASA_URL_FOTO)->getUri();
}

/** Minta Rekognition membaca foto di S3. @return array<string, float> label => keyakinan */
function baca_label(string $key): array
{
    $hasil = (new RekognitionClient(opsi_aws(10)))->detectLabels([
        'Image'         => ['S3Object' => ['Bucket' => konfigurasi()['bucket'], 'Name' => $key]],
        'MaxLabels'     => LABEL_MAKS,
        'MinConfidence' => YAKIN_MIN,
    ]);
    return saring_label($hasil['Labels'] ?? []);
}

function saring_label(array $labels): array
{
    $bersih = [];
    foreach ($labels as $l) {
        $kategori = array_column($l['Categories'] ?? [], 'Name');
        if (!in_array($l['Name'], LABEL_DIABAIKAN, true) && !array_intersect($kategori, KATEGORI_DIABAIKAN)) {
            $bersih[$l['Name']] = round((float) $l['Confidence'], 2);
        }
    }
    return $bersih;
}

/** Hasil: false kalau Rekognition gagal. Laporannya sendiri tetap tersimpan. */
function beri_label(int $barangId, string $key): bool
{
    try {
        $q = db()->prepare('INSERT IGNORE INTO item_labels (item_id, label, confidence) VALUES (?, ?, ?)');
        foreach (baca_label($key) as $label => $yakin) {
            $q->execute([$barangId, $label, $yakin]);
        }
        return true;
    } catch (Throwable $err) {
        error_log("Label barang $barangId gagal: " . $err->getMessage());
        return false;
    }
}
