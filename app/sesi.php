<?php
declare(strict_types=1);

const UMUR_SESI = 7200; // 2 jam tanpa aktivitas

/**
 * Sesi login disimpan di tabel sessions, bukan di disk EC2.
 * Jadi pengguna tetap login walaupun ALB mengirimnya ke EC2 yang lain.
 * ID sesi disimpan sebagai hash, supaya isi tabel tidak bisa dipakai untuk membajak sesi.
 */
final class SesiDatabase implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string|false
    {
        $q = db()->prepare('SELECT data FROM sessions WHERE id = ? AND last_activity > ?');
        $q->execute([hash('sha256', $id), time() - UMUR_SESI]);
        return (string) ($q->fetchColumn() ?: '');
    }

    public function write(string $id, string $data): bool
    {
        if ($data === '') { // pengunjung biasa tidak perlu disimpan
            return $this->destroy($id);
        }
        $q = db()->prepare('INSERT INTO sessions (id, data, last_activity) VALUES (?, ?, ?)
                            ON DUPLICATE KEY UPDATE data = ?, last_activity = ?');
        return $q->execute([hash('sha256', $id), $data, time(), $data, time()]);
    }

    public function destroy(string $id): bool
    {
        return db()->prepare('DELETE FROM sessions WHERE id = ?')->execute([hash('sha256', $id)]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $q = db()->prepare('DELETE FROM sessions WHERE last_activity <= ?');
        $q->execute([time() - UMUR_SESI]);
        return $q->rowCount();
    }

    public function validateId(string $id): bool
    {
        return $this->read($id) !== '';
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }
}

function mulai_sesi(): void
{
    session_set_save_handler(new SesiDatabase(), true);
    session_name('lf_sesi');
    session_start([
        'cookie_httponly' => true,   // tidak bisa dibaca JavaScript
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,   // tolak ID sesi buatan orang lain
        'gc_probability'  => 1,
        'gc_divisor'      => 100,
    ]);
}
