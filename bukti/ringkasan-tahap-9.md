# Ringkasan uji tahap 9 (24 Desember 2026, waktu WIB)

## Uji 1: terminate satu EC2 (health check tiap 15 detik, 2 kali gagal)

| Peristiwa | Waktu | Status layanan |
|---|---|---|
| Sebelum terminate, 2 target healthy | 16:23:50 | Available |
| EC2 i-0c90e5bd5c6c62ec3 di-terminate | 16:24:05 | Sebagian permintaan gagal |
| ALB berhenti memakai EC2 itu, target tersisa healthy | 16:24:32 | Pulih, akses gagal terakhir dimulai sekitar 16:24:29 |
| Pengganti i-03b8c7f7f83da6242 terdaftar | 16:25:23 | Available |
| Pengganti healthy | 16:25:41 | Available |

- Recovery time (terminate sampai pengganti healthy): sekitar 1 menit 40 detik, ketelitian 5-10 detik.
- Akses web dari satu pengunjung tiruan: 46 dari 51 berhasil (90,2%). 5 gagal, semuanya antara 16:24:05 dan 16:24:34.
- Data dan login tetap ada setelah server berganti. Diperiksa di kedua server.
- Sumber: `recovery-*.txt` dan `recovery-*-akses.csv`.

## ApacheBench: 200 permintaan, 10 bersamaan, lewat ALB

| Parameter | Dari laptop | Dari dalam AWS |
|---|---|---|
| Complete requests | 200 | 200 |
| Failed requests | 0 | 0 |
| Requests per second | 3,69 | 133,41 |
| Mean time per request | 2712 ms | 75 ms |
| Transfer rate | 25,33 KB/s | 916,54 KB/s |

- Uji dari dalam AWS dijalankan di salah satu web server, jadi server itu ikut terbebani oleh alat ujinya.
- Uji diulang dari laptop: 3,89 permintaan per detik, 0 gagal.
- Saat diuji, Beranda hanya berisi satu laporan. Dengan lebih banyak foto, angkanya bisa berbeda.

### Diulang setelah desain baru tayang (2026-12-24)

| Parameter | Dari laptop | Dari EC2 pengembangan |
|---|---|---|
| Complete requests | 200 | 200 |
| Failed requests | 0 | 0 |
| Requests per second | 3,87 | 125,53 |
| Mean time per request | 2585 ms | 80 ms |
| Transfer rate | 96,86 KB/s | 3143,43 KB/s |

- Perintah: `ab -l -n 200 -c 10`. Opsi `-l` dipakai karena panjang halaman berbeda sesuai hostname server.
- Alat uji kali ini tidak berjalan di web server, jadi angkanya tidak sepenuhnya sebanding dengan tabel sebelumnya.
- Beranda berisi satu laporan.
