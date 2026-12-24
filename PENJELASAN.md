# Memahami Proyek UniSeek

Nama aplikasinya UniSeek (Uni dari universitas, Seek berarti mencari). Nama resource di AWS tetap memakai awalan `lostfound-`, karena skrip bergantung pada nama itu.

Dokumen ini menjelaskan **apa** yang dibangun, **bagaimana** cara kerjanya, dan **kenapa** dibuat begitu. Cara menyalakan, menghentikan, dan ganti akun ada di bagian 13. Rincian semua perintahnya ada di `PANDUAN.md`.

Baca berurutan. Bagian 1 sampai 4 sudah cukup untuk paham gambaran besarnya. Bagian 5 sampai 9 untuk mendalami, dan bagian 10 untuk latihan sebelum presentasi. Bagian 11 sampai 13 dipakai sebagai rujukan.

## 1. Proyek ini dalam satu menit

Mahasiswa yang kehilangan atau menemukan barang membuat laporan berfoto. AWS membaca isi fotonya, lalu aplikasi menyarankan laporan yang mirip. Orang yang merasa memiliki barang mengajukan klaim, dan admin yang memutuskan.

Yang dinilai bukan hanya webnya, tapi cara webnya berjalan:

> Web ini berjalan di **dua server**. Kalau satu mati, web tetap bisa dibuka dan server penggantinya dibuat otomatis.

## 2. Bayangkan sebuah restoran

| Di restoran | Di proyek ini | Tugasnya |
|---|---|---|
| Penerima tamu di pintu | **ALB** (load balancer) | Mengarahkan tiap tamu ke pelayan yang sedang siap |
| Dua pelayan | **2 EC2** (server web) | Melayani tamu, yaitu menjalankan kode PHP |
| Manajer | **Auto Scaling Group** | Kalau satu pelayan pingsan, memanggil pengganti |
| Buku catatan pesanan | **RDS** (database MySQL) | Menyimpan semua data |
| Gudang | **S3** | Menyimpan foto |
| Ahli pengenal barang | **Rekognition** | Melihat foto dan menyebutkan isinya |
| Lampu peringatan | **CloudWatch** | Memberi tanda kalau ada masalah |
| Gedung dan pintu-pintunya | **VPC dan security group** | Menentukan siapa boleh masuk ke mana |

Intinya: **pelayan tidak menyimpan apa pun di kantongnya.** Pesanan dicatat di buku, barang ditaruh di gudang. Jadi kalau seorang pelayan diganti, tidak ada yang hilang.

Dalam istilah cloud, server webnya disebut **stateless**. Ini ide terpenting di proyek ini.

## 3. Gambar arsitektur

![Arsitektur](laporan/arsitektur.png)

Cara membacanya, dari atas ke bawah:

1. **Pengguna** membuka alamat ALB.
2. **Internet Gateway** adalah pintu antara internet dan jaringan kita (VPC).
3. **ALB** memilih salah satu dari dua EC2.
4. **EC2** menjalankan PHP, lalu mengambil data dari **RDS** dan memakai **S3** serta **Rekognition**.
5. Dua EC2 ada di dua **Availability Zone** (us-east-1a dan us-east-1b). Zona adalah lokasi data center yang terpisah, jadi gangguan di satu zona tidak ikut mematikan zona lain.
6. **RDS hanya satu**, di us-east-1a. Kotak putus-putus di us-east-1b hanya subnet kosong, karena AWS mewajibkan RDS punya subnet di dua zona. Tidak ada database cadangan di sana.

## 4. Apa yang terjadi saat web dipakai

### A. Membuka beranda

1. Browser meminta halaman ke ALB, dan ALB meneruskannya ke salah satu EC2.
2. PHP membaca sesi login dan daftar barang dari RDS.
3. Untuk setiap foto, PHP membuat **presigned URL**, yaitu alamat foto yang hanya berlaku 60 menit.
4. Browser menerima halaman, lalu mengambil fotonya **langsung dari S3** memakai alamat itu.

Di bagian bawah halaman ada nama server yang melayani. Muat ulang beberapa kali, dan namanya bisa berganti.

### B. Membuat laporan (`public/lapor.php`)

1. Aplikasi memastikan kamu sudah login dan formulirnya berasal dari web ini (token CSRF).
2. Isian dan foto diperiksa. Yang dilihat isi filenya, bukan hanya namanya.
3. Foto diperkecil dan **digambar ulang** sebagai JPG baru. Lokasi GPS yang tersembunyi di foto ikut hilang.
4. Foto disimpan ke S3 dengan nama acak.
5. Laporan disimpan ke RDS. Yang dicatat hanya nama fotonya, bukan fotonya.
6. Rekognition membaca foto, dan labelnya disimpan ke RDS.

Kalau langkah 4 atau 5 gagal, laporan dibatalkan. Kalau langkah 6 gagal, laporan tetap tersimpan tanpa label. Alasannya, label hanya fitur tambahan, sedangkan laporan adalah hal utamanya.

### C. Mencari yang "Mungkin cocok" (`app/cocok.php`)

Aplikasi membandingkan label dua foto dengan **skor Jaccard**:

> jumlah label yang sama ÷ jumlah semua label yang berbeda

Contoh nyata dari webmu:

| Laporan | Label |
|---|---|
| Tas selempang kulit (hilang) | Accessories, Strap |
| Tas kulit cokelat (ditemukan) | Accessories, Formal Wear, Tie, Necktie |

Label yang sama ada 1 (Accessories). Semua label yang berbeda ada 5. Jadi skornya 1 ÷ 5 = **20%**.

Skornya kecil padahal keduanya tas. Di foto kedua ada dasi, jadi Rekognition ikut melabeli dasinya. Karena itu skor ini **hanya saran**, dan keputusan tetap di tangan admin.

Yang dibandingkan hanya laporan berlawanan jenis (hilang dengan ditemukan) yang masih aktif.

### D. Klaim (`app/klaim.php`)

1. Saat melapor, pelapor menulis **ciri rahasia**, misalnya "ada goresan di dalam". Ciri ini tidak pernah tampil ke umum.
2. Orang yang mengklaim barang temuan harus menuliskan ciri barangnya.
3. Admin melihat kedua tulisan berdampingan, lalu menyetujui atau menolak.
4. Kalau disetujui, barang menjadi "Sudah diambil" dan klaim lain untuk barang itu otomatis ditolak.

Setiap orang hanya boleh mengklaim **satu kali** per barang, supaya cirinya tidak bisa ditebak berulang-ulang.

## 5. Kenapa login tetap jalan di dua server

Biasanya PHP menyimpan sesi login di disk server. Dengan dua server, masalahnya begini:

> Kamu login di server A. Klik berikutnya masuk ke server B. Server B tidak mengenalmu, jadi kamu diminta login lagi.

Solusinya ada di `app/sesi.php`: sesi disimpan di tabel `sessions` di RDS. Kedua server membaca tabel yang sama, jadi keduanya mengenalmu.

Hitungan login gagal (tabel `login_gagal`) juga disimpan di RDS dengan alasan yang sama. Kalau disimpan per server, penebak password bisa mendapat jatah dua kali lipat.

## 6. Setiap layanan AWS dan alasannya

| Layanan | Dipakai untuk | Kenapa begitu |
|---|---|---|
| **VPC** 10.0.0.0/16 | Jaringan pribadi proyek | 2 subnet publik untuk web, 2 subnet privat untuk database |
| **Security group** | Penjaga pintu tiap lapisan | Lihat bagian 7 |
| **ALB** | Satu alamat untuk dua server | Memeriksa `/health.php` tiap 15 detik dan melewati server yang tidak sehat |
| **EC2** t3.micro | Apache + PHP 8.4 | Kecil dan murah, cukup untuk beban proyek |
| **AMI** | Cetakan server | Berisi sistem, PHP, dan aplikasi, sehingga server baru langsung siap |
| **Launch Template** | Resep membuat server | AMI yang mana, ukuran, security group, dan izinnya |
| **Auto Scaling Group** 2/2/2 | Menjaga jumlah server tetap 2 | Angkanya minimum, yang diinginkan, dan maksimum |
| **RDS MySQL** | Data | AWS mengurus instalasi dan backup. Single-AZ supaya murah |
| **S3** privat | Foto | Foto tidak ikut hilang saat server diganti |
| **Rekognition** | Label foto | Tidak perlu membuat model AI sendiri |
| **CloudWatch** | 2 alarm | CPU di atas 70%, dan ada server yang tidak sehat |
| **LabInstanceProfile** | Izin EC2 ke S3 dan Rekognition | Izinnya sementara dan otomatis, jadi tidak ada access key di kode |

**Kenapa ada EC2 ketiga, `lostfound-web-dev`?** Itu server pengembangan. Aplikasi dipasang dan diuji di sana, lalu dijadikan AMI untuk dua server web. Biasanya dalam keadaan mati.

**Kenapa EC2 di subnet publik?** EC2 perlu keluar ke S3 dan Rekognition. Di subnet privat dibutuhkan jalur tambahan seperti NAT Gateway, yang biayanya kita hindari. Sebagai gantinya, security group hanya menerima permintaan web dari ALB.

## 7. Keamanan

### Pintu berlapis

| Pintu | Port | Yang boleh masuk |
|---|---|---|
| ALB | 80 | Siapa saja |
| EC2 | 80 | Hanya ALB |
| EC2 | 22 (SSH) | Hanya IP laptopmu |
| RDS | 3306 | Hanya EC2 web |

Orang luar tidak bisa menghubungi database secara langsung. Jalurnya hanya lewat aplikasi.

### Serangan yang dicegah aplikasi

| Serangan | Artinya | Pencegahnya |
|---|---|---|
| SQL injection | Menyelipkan perintah database lewat formulir | Prepared statement |
| XSS | Menyelipkan JavaScript ke halaman | Fungsi `e()` dan Content-Security-Policy |
| CSRF | Situs lain mengirim formulir atas namamu | Token rahasia di setiap formulir |
| Menebak password | Mencoba login terus-menerus | Maksimal 5 kali gagal per email dan IP dalam 15 menit |
| Pencurian database | Password bocor | Yang disimpan hanya hash bcrypt |
| File jahat | Mengunggah file yang menyamar sebagai foto | Isi file diperiksa, lalu fotonya digambar ulang |

Password database ada di `/etc/lostfound/config.php` pada server, di luar folder yang bisa dibuka dari web.

## 8. Uji terpenting: satu server dimatikan

| Waktu | Kejadian |
|---|---|
| 16:24:01 | Perintah terminate dikirim |
| Sekitar 30 detik pertama | 5 dari 51 akses gagal |
| 16:24:32 | ALB berhenti memakai server yang mati, web kembali normal |
| 16:25:17 | Auto Scaling meluncurkan server baru |
| 16:25:41 | Server baru sehat |

**Kenapa ada gangguan sekitar 30 detik?** ALB memeriksa server tiap 15 detik dan baru menganggapnya tidak sehat setelah 2 kali gagal. Selama itu sebagian permintaan masih bisa dikirim ke server yang mati.

**Total pemulihan sekitar 1 menit 40 detik**, tanpa campur tangan manusia, dan datanya tetap ada.

Uji kinerjanya: 200 permintaan, 10 sekaligus, tidak ada yang gagal. Hasilnya 125,53 permintaan per detik dari dalam AWS dan 3,87 dari laptop. Penyebab bedanya kemungkinan besar jarak Indonesia ke Amerika Serikat, bukan servernya.

## 9. Batasan dan biaya

**Jangan pernah bilang seluruh sistem ini high availability.** Yang benar:

> High availability hanya di bagian web. Database memakai Single-AZ, jadi kalau RDS mati, aplikasinya ikut berhenti.

| Batasan | Perbaikannya |
|---|---|
| Database hanya satu | RDS Multi-AZ |
| Masih HTTP | HTTPS dengan sertifikat ACM dan domain |
| EC2 di subnet publik | Subnet privat dengan NAT Gateway atau VPC endpoint |
| Jumlah server tetap 2 | Scaling policy mengikuti beban |
| Pembaruan aplikasi manual | CI/CD |

Ada satu risiko lagi yang bagus untuk dijelaskan. `/health.php` ikut memeriksa database. Kalau database mati, **kedua** server dianggap tidak sehat dan Auto Scaling terus menggantinya, padahal servernya baik-baik saja. Karena itu `lab.sh start` menunggu RDS siap sebelum menyalakan server web.

Estimasi biaya:

| Skenario | Estimasi |
|---|---|
| 1 bulan menyala terus | USD 63,46 |
| 10 hari menyala terus | USD 20,86 |
| 10 hari, menyala seperlunya | USD 7,29 |

Biaya aktualnya kamu lihat sendiri di halaman Learner Lab.

## 10. Pertanyaan yang mungkin muncul

Tutup jawabannya, coba jawab dengan kalimatmu sendiri, lalu cocokkan.

**Kenapa foto tidak disimpan di EC2 saja?**
Foto di server A tidak terlihat dari server B, dan ikut hilang saat server A diganti.

**Apa beda ALB dan Auto Scaling Group?**
ALB membagi permintaan ke server yang sehat. Auto Scaling Group menjaga jumlah server. ALB tidak bisa membuat server, dan Auto Scaling tidak membagi permintaan.

**Kenapa disebut 2/2/2? Bukankah auto scaling harus bisa bertambah?**
Di sini fungsinya untuk mengganti server yang gagal, bukan menambah kapasitas. Dibatasi 2 supaya biaya terkendali.

**Bagaimana EC2 bisa membuka S3 tanpa access key?**
EC2 memakai IAM role lewat LabInstanceProfile. AWS memberi kredensial sementara yang berganti otomatis.

**Bucket-nya privat, kenapa fotonya tampil?**
PHP membuat presigned URL yang berlaku 60 menit. Alamat foto tanpa tanda tangan itu ditolak dengan kode 403.

**Kenapa ada 5 akses gagal? Berarti tidak high availability?**
High availability berarti gangguannya singkat dan pulih sendiri, bukan tanpa gangguan sama sekali. Health check yang lebih sering bisa memperpendeknya, tapi server yang hanya lambat sebentar jadi lebih mudah dianggap mati.

**Apa yang terjadi kalau zona us-east-1a mati seluruhnya?**
Server di us-east-1b tetap hidup, tapi database ada di us-east-1a. Jadi aplikasinya tetap berhenti. Ini alasan Multi-AZ ada di daftar perbaikan.

**Kenapa memakai us-east-1, bukan Region yang lebih dekat?**
Learner Lab membatasi Region yang boleh dipakai. Akibatnya, akses dari Indonesia terasa lebih lambat.

**Kenapa skornya memakai Jaccard?**
Rumusnya sederhana, mudah dijelaskan, dan cocok untuk membandingkan dua kumpulan label. Kelemahannya, semua label dianggap sama penting.

## 11. Isi setiap folder

### Gambaran umum

| Folder | Untuk apa | Ikut ke server? |
|---|---|---|
| `public/` | Halaman yang dibuka pengunjung | Ya |
| `app/` | Otak aplikasi, tidak bisa dibuka dari browser | Ya |
| `sql/` | Struktur tabel database | Ya |
| `bin/` | Perintah bantu yang dijalankan dari terminal | Ya |
| `vendor/` | Paket PHP, terutama AWS SDK | Ya, dipasang ulang di server |
| `infra/` | Skrip untuk membuat dan mengatur resource AWS | Tidak |
| `bukti/` | Hasil uji dan gambar bukti | Tidak |
| `laporan/` | Laporan Word dan diagram arsitektur | Tidak |
| `pengumpulan/` | ZIP yang siap dikumpulkan | Tidak |
| `node_modules/` | Alat pembuat CSS (Tailwind), hanya dipakai di laptop | Tidak |

**Kenapa `public/` dan `app/` dipisah?** Apache hanya membuka folder `public/`. Kode di `app/` tidak punya alamat web, jadi tidak bisa diminta langsung dari browser.

Folder `vendor/` dan `node_modules/` dibuat otomatis oleh Composer dan npm. Jangan diedit, dan tidak perlu dipelajari.

### public/

| File | Isi |
|---|---|
| `index.php` | Beranda, pencarian, dan daftar barang |
| `detail.php` | Satu barang, tombol klaim, dan bagian "Mungkin cocok" |
| `lapor.php` | Formulir laporan dan unggah foto |
| `login.php`, `daftar.php` | Masuk dan membuat akun |
| `admin.php` | Grafik, klaim yang menunggu, dan pengelolaan laporan |
| `health.php` | Pemeriksaan kesehatan untuk ALB |
| `assets/` | CSS, JavaScript, dan gambar. `app.js` untuk interaksi, `latar.js` untuk barang yang melayang |

### app/

| File | Isi |
|---|---|
| `bootstrap.php` | Dimuat pertama kali: memanggil file lain, mengatur keamanan, memulai sesi |
| `db.php` | Koneksi ke RDS |
| `sesi.php` | Sesi login yang berlaku di kedua server |
| `akun.php` | Daftar, login, dan pembatasan percobaan login |
| `barang.php` | Menyimpan, mencari, dan mengubah laporan, serta data untuk grafik |
| `foto.php` | Mengolah foto, S3, dan Rekognition |
| `cocok.php` | Skor Jaccard |
| `klaim.php` | Mengajukan dan memutuskan klaim |
| `fungsi.php` | Fungsi kecil bersama: hak akses, token CSRF, format tanggal, ikon |
| `tailwind.css` | Sumber CSS. Hasil jadinya `public/assets/app.css` |
| `views/` | Potongan tampilan: header, footer, kartu barang, grafik admin, dan lainnya |

### infra/

Nomor di depan nama file adalah tahap pembuatannya.

| Skrip | Isi |
|---|---|
| `02-...` | VPC, subnet, dan security group |
| `03-...` | S3 dan RDS |
| `04-...` | EC2 pengembangan dan pengiriman aplikasi |
| `07-...` | Alarm dan pemeriksaan keamanan |
| `08-...` | AMI, Launch Template, dan ALB |
| `09-...` | Auto Scaling Group, uji pemulihan, dan penggantian server |
| `10-hapus-semua.sh` | Cleanup akhir. **Hati-hati**, opsi `--hapus` menghapus semuanya |
| `lab.sh` | Lihat status, nyalakan, atau hentikan |
| `pindah-akun.sh` | Membangun ulang di akun lain |
| `perbarui-ip.sh` | Dipakai saat ganti Wi-Fi |
| `jadikan-admin.sh` | Menjadikan akun terdaftar sebagai admin |
| `setup-ec2.sh` | Dijalankan otomatis oleh EC2 saat pertama kali menyala: memasang Apache dan PHP |
| `_umum.sh` | Bagian yang dipakai bersama oleh skrip lain, tidak dijalankan sendiri |

### bin/, sql/, bukti/, dan laporan/

| Lokasi | Isi |
|---|---|
| `bin/pasang-db.php` | Membuat tabel dan user database. Dipanggil oleh `04-deploy.sh` |
| `bin/jadikan-admin.php` | Dipanggil oleh `infra/jadikan-admin.sh` |
| `bin/buat-zip.sh` | Membuat ZIP di `pengumpulan/` setelah memeriksa tidak ada rahasia |
| `sql/schema.sql` | Perintah pembuatan enam tabel |
| `bukti/E...png`, `T...png` | Gambar bukti sesuai nomor di laporan |
| `bukti/apachebench-...` | Hasil uji kinerja |
| `bukti/recovery-...` | Catatan uji saat satu server dimatikan |
| `bukti/cli/` | Keluaran asli perintah AWS |
| `laporan/` | Laporan Word dan gambar arsitektur |

### File di folder utama

| File | Isi |
|---|---|
| `PENJELASAN.md`, `PENJELASAN.docx` | Dokumen ini |
| `PANDUAN.md` | Semua perintah operasional |
| `CATATAN-PROGRES.md` | Catatan pengerjaan untuk asisten |
| `KREDIT-GAMBAR.md` | Sumber foto yang dipakai di web |
| `config.example.php` | Contoh konfigurasi. Yang asli hanya ada di server |
| `composer.json`, `package.json` | Daftar paket PHP dan alat CSS yang dibutuhkan |

Kalau hanya sempat membaca tiga file, pilih `app/sesi.php`, `app/cocok.php`, dan `public/health.php`. Ketiganya pendek dan memuat ide utama proyek.

### Tabel database

| Tabel | Isi |
|---|---|
| `users` | Akun dan perannya (mahasiswa atau admin) |
| `items` | Laporan barang |
| `item_labels` | Label foto, satu baris per label |
| `claims` | Klaim dan keputusannya |
| `sessions` | Sesi login |
| `login_gagal` | Hitungan login gagal |

## 12. Latihan 15 menit

Lakukan saat lab menyala:

1. Buka web, muat ulang beberapa kali, dan perhatikan nama server di bawah halaman.
2. Tambahkan `/health.php` di belakang alamat web. Cari `connected` dan `hostname`.
3. Buka laporan "Tas selempang kulit", lalu hitung sendiri skor 20% tadi.
4. Di Console buka **EC2 > Target Groups > lostfound-tg > Targets**. Pastikan ada dua target `healthy` di zona berbeda.
5. Buka **S3**, pilih bucket `lostfound-foto-...`, klik satu foto, lalu buka **Object URL**-nya. Hasilnya harus ditolak.
6. Jelaskan gambar di bagian 3 dengan suara keras, tanpa melihat teksnya. Kalau lancar, kamu siap presentasi.

## 13. Mulai sesi, stop, dan ganti akun

Buka folder proyek di VS Code, lalu **Terminal > New Terminal**. Ketik ini sekali setiap membuka terminal baru:

```
Set-Alias gitbash "C:\Program Files\Git\bin\bash.exe"
```

### Pilih sesuai kebutuhan

| Situasi | Yang dilakukan | Data |
|---|---|---|
| Mulai kerja | `gitbash infra/lab.sh start` | Tetap ada |
| Berhenti sebentar | `gitbash infra/lab.sh stop` | Aman |
| Tidak dipakai beberapa hari | Hapus ALB, lalu stop | Aman, tapi alamat web berubah |
| Ganti akun lab | Bangun ulang di akun baru | **Mulai kosong** |
| Proyek sudah dinilai | Cleanup | **Hilang permanen** |

### A. Mulai sesi

1. Di Learner Lab klik **Start Lab** dan tunggu lampunya hijau.
2. Tekan **Win + R**, lalu jalankan `notepad %USERPROFILE%\.aws\credentials`.
3. Di Learner Lab buka **AWS Details**, klik **Show** di sebelah AWS CLI, dan salin semuanya, termasuk baris `[default]`.
4. Di Notepad tekan **Ctrl+A**, **Ctrl+V**, lalu **Ctrl+S**. Ini diulang setiap sesi karena kredensialnya selalu berganti.
5. Jalankan `gitbash infra/lab.sh start`.
6. Tunggu RDS menjadi `available`. Periksa dengan `gitbash infra/lab.sh status`.
7. Jalankan `gitbash infra/lab.sh start` **sekali lagi**. Server web baru dinyalakan setelah database siap.
8. Web siap kalau baris ASG menampilkan `2 2 2 2`.

Start Lab bisa ikut menyalakan "Web Server 1" dan `lostfound-web-dev`. Matikan lewat Console kalau tidak dipakai.

### B. Berhenti sebentar

Jalankan `gitbash infra/lab.sh stop`. Kedua server web dihapus dan database dihentikan. Saat dinyalakan lagi, server web dibuat baru dari AMI.

- ALB tidak bisa dihentikan, jadi tetap ditagih. Alamat webnya tetap sama.
- Kalau tidak dipakai beberapa hari, hapus juga ALB dengan `gitbash infra/08-hapus-alb.sh`. Buat lagi dengan `gitbash infra/08-buat-alb.sh`. Alamatnya berubah, jadi alamat di laporan perlu diganti.
- RDS dinyalakan lagi otomatis oleh AWS setelah 7 hari. Periksa statusnya kalau berhenti lama.
- **Tombol End Lab saja tidak cukup.** RDS tetap menyala dan ditagih.

### C. Ganti akun lab

Akun pengguna, laporan, klaim, dan foto **tidak ikut pindah**. Kodenya aman karena ada di laptop. Tanya dosen dulu apakah boleh ganti akun.

1. Selagi akun lama masih bisa dibuka, simpan semua bukti dan catat biayanya.
2. Hentikan akun lama dengan `gitbash infra/lab.sh stop`. Kalau memang tidak dipakai lagi, lakukan cleanup (bagian D) sebelum mengganti kredensial.
3. Start Lab di akun baru, lalu isi kredensialnya seperti bagian A langkah 2 sampai 4.
4. Jalankan `gitbash infra/pindah-akun.sh` untuk melihat akun mana yang aktif. Perintah ini belum membuat apa pun.
5. Kalau ID-nya benar, jalankan `gitbash infra/pindah-akun.sh ID-AKUN-BARU`. Ini membuat jaringan, S3, dan RDS.
6. Di akun baru buka **AWS Details > Download PEM**, simpan sebagai `C:\Users\Hp\.ssh\labsuser.pem`, menggantikan yang lama.
7. Tunggu RDS `available`, lalu jalankan `gitbash infra/04-buat-ec2.sh`. Beberapa menit kemudian jalankan `gitbash infra/04-deploy.sh`.
8. Jalankan `gitbash infra/08-buat-ami.sh`, lalu `gitbash infra/08-buat-alb.sh`.
9. Ulangi `gitbash infra/08-cek-alb.sh` sampai AMI `available` dan ALB `active`.
10. Jalankan `gitbash infra/09-buat-asg.sh`, lalu `gitbash infra/08-tutup-akses-langsung.sh`.
11. Daftar akun di web, lalu jadikan admin dengan `gitbash infra/jadikan-admin.sh email-kamu@contoh.com`.

Biaya di kedua akun perlu dilaporkan. Alamat web dan bukti di laporan juga perlu disesuaikan.

### D. Cleanup setelah dinilai

1. Pastikan semua bukti sudah tersimpan dan laporan sudah lengkap.
2. Lihat daftarnya dengan `gitbash infra/10-hapus-semua.sh`. Perintah ini tidak menghapus apa pun.
3. Kalau sudah yakin, jalankan `gitbash infra/10-hapus-semua.sh --hapus` dan ketik `HAPUS`.

Mode hapus ini belum pernah dijalankan. Kalau berhenti di tengah jalan, baca pesannya, lalu jalankan lagi perintah yang sama.

### Kalau ada masalah

| Gejala | Coba ini |
|---|---|
| "Kredensial lab tidak valid atau kedaluwarsa" | Ulangi bagian A langkah 1 sampai 4 |
| SSH gagal setelah ganti Wi-Fi | `gitbash infra/perbarui-ip.sh` |
| "RDS belum available" | Tunggu beberapa menit, lalu ulangi |
| Web menampilkan 502 atau 503 | Periksa `gitbash infra/lab.sh status`. Server atau database mungkin belum siap |
| Browser memberi peringatan tidak aman | Web ini memakai HTTP. Pastikan alamatnya diawali `http://` |
