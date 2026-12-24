# Catatan Progres: UniSeek

> **Kondisi AWS sejak 2026-12-25 00:50 WIB:** semua dimatikan atas izin pengguna. ALB dan alarm target DIHAPUS, ASG 0 server, RDS stopped (AWS menyalakannya lagi otomatis sekitar 1 Januari 2027), semua EC2 stopped. Data aman. Cara menyalakan: PANDUAN bagian "Kalau ALB sudah dihapus" (belum pernah diuji utuh). Setelah itu alamat ALB baru: perbarui bukti T06, T02 bila perlu, laporan, dan catatan ini.

> **Nama baru (2026-12-25):** pengguna mengganti nama aplikasi dari "Lost & Found Kampus" menjadi **UniSeek**. Yang berubah hanya nama yang dilihat orang (web, dokumen, presentasi). Resource AWS, database, `/var/www/lostfound`, nama ZIP, dan nama file laporan TETAP. SUDAH TAYANG di AWS bersama ubahan teks di `lapor.php`, `index.php`, dan `app.js`: AMI `ami-09a62625f9b8bc2e4`, Launch Template versi 4 (default), server `i-0e1623e3dd3b0aa99` (1a) dan `i-0beeb78f3e686b478` (1b). Uji: lokal 68, EC2 64, ALB 64, semua lulus. 31 dari 31 akses 200 selama penggantian. Bukti E05-aplikasi, E05-dashboard-admin, T02, dan T06 diambil ulang 25 Des 00:21, laporan dan presentasi sudah memakai yang baru. T05 dan bukti CLI lain tetap dari 24 Des, jadi ID server di dalamnya adalah server sebelumnya. `PENJELASAN.md/.docx` adalah panduan belajar pribadi, tidak ikut ZIP.

File serah terima untuk melanjutkan sesi mentoring. Tidak berisi kredensial.
Terakhir diperbarui: 2026-12-24, tahap 10 berjalan: draf laporan dan diagram selesai, screenshot belum ada. ALB, ASG (2 EC2), DAN RDS MENYALA DAN DITAGIH.

## Peran dan cara membantu (permintaan pengguna)

- Peran: mentor AWS dan PHP untuk mahasiswa CS-Math. Penjelasan dalam Bahasa Indonesia yang sederhana.
- Satu tahap per jawaban, lalu tunggu pengguna bilang "lanjut".
- Setiap tahap berisi: langkah di AWS Console, kode lengkap, cara menguji, dan screenshot yang perlu diambil untuk laporan.
- Kalau sesuatu tidak bisa dilakukan di Learner Lab, sampaikan dan beri alternatif.
- Jangan mengarang hasil uji atau angka biaya.
- Pedoman proyek sudah diterima (`OneDrive_2026-12-23.zip`, diabaikan Git). Ringkasannya di bagian "Pedoman dosen". Aplikasi tugas (CloudTask) di pedoman hanya contoh, abaikan.

## Spesifikasi proyek (ringkas)

Mata kuliah Cloud Technology Practice, 10 hari, AWS Academy Learner Lab.

- Pengguna aplikasi: pengunjung (lihat dan cari), mahasiswa login (lapor dan klaim), admin (periksa klaim, ubah status).
- Halaman:
  - `index.php`: navbar, hero dengan tombol "Saya Kehilangan" dan "Saya Menemukan", pencarian (nama, deskripsi, label), filter status, galeri kartu, pagination, pesan saat hasil kosong.
  - `lapor.php`: wajib login. Jenis Hilang/Ditemukan, nama, deskripsi, lokasi, tanggal, foto JPG/PNG maksimal 5 MB dengan preview, ciri rahasia (tidak tampil publik). Alur: upload ke S3, panggil Rekognition, simpan label, buka detail. Kalau Rekognition gagal, laporan tetap tersimpan.
  - `detail.php`: foto besar, info, status, label. Form klaim untuk barang temuan (wajib login). "Mungkin cocok": 3 barang jenis lawan dengan skor Jaccard tertinggi, skor 0 disembunyikan. Pelapor barang hilang bisa menandai barangnya sudah kembali.
  - `login.php`: login dan daftar di satu halaman, `password_hash`, pesan error yang jelas.
  - `admin.php`: ringkasan jumlah per status, daftar klaim dibandingkan dengan ciri rahasia, tombol Setujui/Tolak (disetujui berarti status "Sudah diambil"), ubah status, hapus laporan.
  - `health.php`: JSON berisi status, koneksi database, dan hostname EC2. HTTP 200 kalau sehat, 503 kalau database gagal.
- UI: Tailwind (CDN saat pengembangan, build dengan Tailwind CLI sebelum membuat AMI), header/navbar/footer lewat include PHP, warna indigo, font Inter, kartu 1/2/3-4 kolom, badge merah/hijau/abu-abu, pesan sukses/gagal, footer menampilkan hostname EC2.
- Teknologi: PHP, Apache, AWS SDK for PHP (Composer), Amazon Linux 2023, EC2 micro, gp3 8 GB, RDS MySQL Single-AZ 20 GB, S3 privat dengan presigned URL, VPC 10.0.0.0/16 (2 subnet publik, 2 subnet DB, IGW), ALB, Target Group, Launch Template, ASG min/desired/max 2, CloudWatch basic dan 2 alarm, LabInstanceProfile tanpa access key di kode.
- Batasan: maksimal USD50 dengan target USD10. Tanpa NAT Gateway, Elastic IP, Multi-AZ, dan Bedrock.
- Keamanan: SG ALB 80 dari publik; web 80 dari ALB dan 22 dari IP pengguna; RDS 3306 dari web. Password database disimpan di file konfigurasi di luar web root. Sesi disimpan di database. Prepared statement, CSRF, escape output, validasi file.
- Urutan kerja:
  1. Cek lab, diagram, biaya
  2. VPC dan SG
  3. S3, RDS, skema database
  4. EC2 dan semua halaman dengan data contoh
  5. Database, login, laporan, klaim, admin
  6. Upload S3, Rekognition, pencocokan
  7. health.php, CloudWatch, tinjauan keamanan
  8. AMI, Launch Template, Target Group, ALB
  9. ASG, uji terminate, catat waktu recovery, `ab -n 200 -c 10`
  10. Laporan, presentasi 5-7 menit, cleanup

## Pedoman dosen (yang memengaruhi pekerjaan)

- CPEN6232010, 30% nilai mata kuliah. Luaran: laporan (template Word tersedia di zip), source ZIP tanpa rahasia, diagram, folder bukti E01-E08 dan T01-T10, presentasi/video 5-7 menit, bukti biaya, bukti cleanup.
- Uji T01-T10: buka DNS ALB, buat/ubah data, upload S3, health.php, dua target Healthy, dua hostname, terminate satu EC2, target pengganti Healthy, keamanan, biaya dan cleanup.
- Alarm di template: EC2 CPUUtilization > 70% selama 5 menit, ALB UnHealthyHostCount >= 1.
- Tabel recovery butuh timestamp hh:mm:ss: sebelum terminate, saat terminate, target tersisa sehat, pengganti diluncurkan, pengganti Healthy.
- ApacheBench: complete, failed, requests/second, mean time per request, transfer rate.
- Tabel biaya: EC2, IPv4 publik, EBS, RDS, storage RDS, ALB, S3, CloudWatch; estimasi vs aktual. Peringatan pada USD20.
- LO1: model cloud, enam keunggulan cloud, estimasi bulanan vs 10 hari.
- Template memakai `sql/schema.sql` dan prefix objek S3. ASG health check type: ELB.
- Jangan menyebut database high availability (mengurangi nilai). Kredensial tidak boleh terlihat di bukti.
- Hapus akses HTTP langsung ke EC2 setelah ALB berfungsi.

## Tahap 1: SELESAI

Hasil `cek-lab.sh` di CloudShell (dikirim pengguna lewat screenshot):

- Akun `808488341184`, user `voclabs/user4883686`, region us-east-1.
- AZ: 1a-1f. t3.micro tersedia di 1a, 1b, 1c, 1d, 1f (tidak di 1e).
- Key pair `vockey` ada. LabInstanceProfile memakai role `LabRole`.
- AMI AL2023 terbaru saat itu: `ami-03bb220679d2049ac`.
- RDS MySQL db.t3.micro gp2 tersedia, versi tertinggi 9.7.4. Rencana: pakai MySQL 8.4 (LTS).
- S3 0 bucket, ALB 0, ASG 0, alarm 0, SNS topic 1 (bawaan lab).
- **Ada 1 EC2 running yang tidak diketahui asalnya.** Ternyata "Web Server 1" (`i-0c568dc437a01e757`, t2.micro, VPC lama `vpc-05d3cf525ca46566c`). Sudah di-stop 2026-12-24 atas izin pengguna. Bisa menyala lagi saat Start Lab, jadi cek setiap sesi.
- Tes Rekognition DetectLabels lewat S3 berhasil: Bag/Handbag 93%, tapi latar foto juga ikut terbaca (Home Decor, Furniture, Couch, Chair, Living Room, Person). Di tahap 6 perlu daftar label yang diabaikan dan confidence minimum yang lebih tinggi supaya skor Jaccard tidak tercemar. Bucket tes sudah dihapus.

Fakta dari Readme Learner Lab:
- Region hanya us-east-1 dan us-west-2.
- RDS: storage gp2 saja, Enhanced Monitoring tidak didukung (harus dimatikan), RDS tidak otomatis berhenti saat sesi habis, dan RDS yang di-stop menyala sendiri setelah 7 hari.
- EC2 dihentikan saat sesi habis dan dinyalakan ulang saat Start Lab berikutnya. IP publik berubah.
- Maksimal 9 EC2 running. 20 atau lebih membuat akun dinonaktifkan.
- Data budget tertunda 8-12 jam. Melebihi budget berarti akun dinonaktifkan.
- Cost Explorer, SNS, Session Manager, dan Tag Editor tersedia.
- Rekognition: "Detected Label Limit - 1000". Artinya tidak jelas, jadi anggap batas total. Gunakan MaxLabels 10 dan hemat saat tes.

Estimasi biaya (dari harga yang diingat, pengguna diminta mengecek ulang di Pricing Calculator): skenario semua menyala 24 jam selama 10 hari sekitar $21.60, skenario hemat sekitar $7.00 (ALB/ASG hanya 48 jam, RDS di-stop saat tidak dipakai). Catatan: IPv4 publik ditagih $0.005/jam.

## Tahap 2: SELESAI DIBUAT (2026-12-24), screenshot belum dikonfirmasi

Dibuat lewat `infra/02-buat-jaringan.sh`, diverifikasi di akun asli lewat `infra/02-cek-jaringan.sh`. Skrip buat lalu diganti versi paralel (perintahnya identik pada uji tiruan, belum pernah dijalankan di akun asli).

- VPC `vpc-0d31cca635d55d99f`, IGW `igw-09029ee4fade02061`
- Subnet publik `subnet-0ff508a118118b17d` (1a), `subnet-0dba1e6b58b481b9c` (1b); DB `subnet-074b05327cea734fd` (1a), `subnet-0675abc6d5d91c9d8` (1b)
- Route table publik `rtb-0617582342cbf83f8`, DB `rtb-04359ecc0ae4b70e6`
- SG: alb `sg-0039b3d3740c0046c`, web `sg-0456f9eff64ce8efb`, db `sg-08573bf6cb1cc32b5`
- Aturan web 22 dan 80 terikat ke IP laptop saat itu. Kalau IP berubah, aturannya harus diperbarui.
- Satu panggilan AWS CLI dari laptop butuh sekitar 5 detik, jadi jalankan yang independen secara paralel.

Rencana:
- Wizard "VPC and more" dengan nama `lostfound`, 10.0.0.0/16, 2 AZ (1a, 1b), NAT None, VPC endpoint None, DNS hostnames dan resolution aktif.
- Subnet: publik 10.0.1.0/24 (1a) dan 10.0.2.0/24 (1b) dengan auto-assign public IPv4 diaktifkan manual. Private/DB 10.0.11.0/24 (1a) dan 10.0.12.0/24 (1b).
- SG di `lostfound-vpc`:
  - `lf-alb-sg`: 80 dari 0.0.0.0/0
  - `lf-web-sg`: 80 dari lf-alb-sg, 22 dari My IP, dan **80 dari My IP sementara** (penyimpangan dari spesifikasi yang sudah dijelaskan ke pengguna, dihapus di tahap 7; alternatifnya SSH tunnel)
  - `lf-db-sg`: 3306 dari lf-web-sg
- Skrip verifikasi `cek-vpc.sh` (bash, untuk CloudShell) sudah diberikan di chat dan belum dijalankan.

## Tahap 3: SELESAI DIBUAT (2026-12-24), screenshot belum dikonfirmasi

- Bucket `lostfound-foto-3f85f472`: terverifikasi privat (akses langsung 403, presigned URL 200, AES256).
- RDS `lostfound-db` available dan sesuai rencana (diverifikasi).
- `infra/lab.sh status|stop|start`: hentikan/nyalakan semua. Stop/start baru diuji dengan AWS tiruan. Supaya dikenali, EC2 harus diberi tag `Project=lostfound`, ASG bernama `lostfound-asg`, ALB bernama `lostfound-alb`.
- Pindah akun lab: ID akun dibaca dari `C:\Users\Hp\.lostfound\akun-lab`. Semua ID dan nama bucket harus berasal dari konfigurasi, jangan ditulis tetap di kode. Pengguna memilih pindah akun TANPA backup data: `infra/pindah-akun.sh`, langkahnya di `PANDUAN.md`. Setup EC2 berupa skrip karena AMI terikat ke akun.

- `infra/03-buat-storage.sh` (S3 `lostfound-foto-<acak>` dan RDS `lostfound-db`, MySQL 8.4.13) dan `infra/03-cek-storage.sh`. Sudah dijalankan di akun asli.
- `sql/schema.sql`: users, items, item_labels, claims, sessions. Sudah diuji di MariaDB 10.4 lokal, belum di MySQL 8.4. Impor ke RDS dilakukan dari EC2 di tahap 4 karena RDS privat.
- Password master RDS dibuat acak ke `C:\Users\Hp\.lostfound\db-master-password`. Jangan ditampilkan atau dimasukkan ke proyek.
- Aplikasi nanti memakai user database sendiri dengan hak terbatas, bukan `lfadmin`.
- Harga resmi us-east-1 (daftar harga publik AWS, berlaku 2026-12-01): db.t3.micro MySQL Single-AZ $0.017/jam, storage gp2 $0.115/GB-bulan. Pricing API ditolak di lab.

## Tahap 4: SELESAI DIBUAT (2026-12-24), screenshot belum dikonfirmasi

- EC2 `lostfound-web-dev` = `i-06f629f0ff806ee78` (1a), PHP 8.4.29. Skema terpasang di RDS MySQL 8.4.13 lewat TLS, user aplikasi `lostfound_app`. IP publik berubah tiap start.
- Halaman: `public/` (index, lapor, detail, login, admin), logika di `app/`. Sudah diuji di laptop dengan data contoh.
- `infra/setup-ec2.sh` (user data), `infra/04-buat-ec2.sh`, `infra/04-deploy.sh` (kirim aplikasi, tulis `/etc/lostfound/config.php`, pasang skema lewat `bin/pasang-db.php`). Semuanya sudah jalan di akun asli. Deploy sekitar 30 detik.
- Kunci SSH ada di `C:\Users\Hp\.ssh\labsuser.pem`, izin sudah dibatasi.
- Tailwind CDN v4, gaya bersama di `app/tailwind.css`. Diganti build CLI sebelum AMI.
- Harga: t3.micro $0.0104/jam (daftar harga AWS). IPv4 dan gp3 belum dicek ulang.
- `PANDUAN.md`: panduan stop/start dan ganti akun untuk pengguna. Tambahkan skrip tahap berikutnya ke sana.

- Edge dan Chrome headless memblokir `http://` publik (HTTPS-First). Untuk screenshot otomatis pakai Edge dengan `--disable-features=HttpsUpgrades,HttpsFirstBalancedMode,HttpsFirstBalancedModeAutoEnable`.
- Jangan memakai path `/c/...` untuk curl atau program Windows setelah `source infra/_umum.sh`, karena konversi path dimatikan.

## Tahap 5: SELESAI (2026-12-24), screenshot belum dikonfirmasi

- `app/akun.php`, `app/barang.php`, `app/klaim.php`, `app/sesi.php` (sesi di tabel `sessions`, ID disimpan sebagai hash, 2 jam). Data contoh sudah dihapus.
- Uji 50 skenario lolos di laptop (dua server PHP, satu database) dan di EC2 dengan RDS asli. Data ujinya sudah dihapus.
- Admin dibuat dengan mendaftar di web lalu `infra/jadikan-admin.sh EMAIL`. Belum dipastikan pengguna sudah melakukannya.
- Admin hanya bisa mengubah status antara jenis asli laporan dan "Sudah diambil", supaya laporan hilang tidak berubah menjadi temuan.

## Tahap 6: SELESAI (2026-12-24), screenshot belum dikonfirmasi

- `app/foto.php`: foto digambar ulang jadi JPG maks 1600 px (EXIF/GPS hilang, arah diperbaiki), S3 prefix `foto/`, presigned URL 60 menit, Rekognition MaxLabels 10 dan MinConfidence 80. Label latar, orang, dan warna diabaikan.
- Urutan: S3 dulu, lalu database, lalu Rekognition. S3 gagal = laporan tidak disimpan. Rekognition gagal = laporan tetap tersimpan tanpa label.
- Butuh `php8.4-gd` (sudah dipasang di EC2 dan masuk `setup-ec2.sh`). `vendor/` lokal diabaikan Git.
- Uji di EC2 dengan S3, Rekognition, dan RDS asli: 53 lolos. S3/Rekognition gagal diuji di laptop dengan layanan tiruan. Dipakai belasan panggilan Rekognition untuk uji.
- Config boleh berisi kunci `aws` (opsi tambahan SDK), dipakai untuk layanan tiruan saat uji lokal.

## Tahap 7: SELESAI (2026-12-24), screenshot belum dikonfirmasi

- `public/health.php`: 200/503, tanpa sesi. Database mati terdeteksi sekitar 2-3 detik.
- Batas login: 5 gagal per email+IP dan 50 per IP dalam 15 menit (tabel `login_gagal`). IP asli dibaca dari X-Forwarded-For hanya kalau pengirimnya 10.0.x.x (ALB).
- Alarm `lostfound-cpu-tinggi` untuk EC2 pengembangan (`infra/07-buat-alarm.sh`). Tahap 9: arahkan ke dimensi AutoScalingGroupName.
- `infra/07-cek-keamanan.sh` untuk bukti T09.
- Uji di EC2: 59 lolos. Saat dicek, database masih kosong: pengguna belum membuat akun atau laporan.
- Port 80 dari IP mahasiswa BELUM dihapus. Pedoman meminta dihapus setelah ALB berfungsi, jadi dilakukan di akhir tahap 8. Deskripsi aturannya tetap `sementara-hapus-di-tahap-7` karena dipakai `perbarui-ip.sh`.
- Risiko tahap 9: health.php menjawab 503 kalau RDS mati, jadi ASG dengan health check ELB akan mengganti EC2 terus-menerus. Nyalakan RDS dulu sebelum ASG, dan perbaiki urutan di `lab.sh start`.

## Tahap 8: SELESAI DIBUAT (2026-12-24), screenshot belum dikonfirmasi

- ALB `http://lostfound-alb-487449710.us-east-1.elb.amazonaws.com/` (berubah kalau ALB dibuat ulang), Target Group `lostfound-tg`, Launch Template `lt-0faa48ff3526bbb0b` versi 1, AMI `ami-040ad0d2b6e60ad01` (available).
- Uji 59 skenario lolos lewat alamat ALB. Port 80 dari IP mahasiswa sudah dihapus, `07-cek-keamanan.sh` bersih. Menjalankan `02-buat-jaringan.sh` lagi akan membuat aturan itu kembali.
- Pengguna sudah diberi tahu: ALB harus dihapus (`08-hapus-alb.sh`) sebelum berhenti total, data tetap aman.

- Sudah di EC2: CSS hasil `npm run css` (Tailwind CLI v4, `public/assets/app.css`), Content-Security-Policy, uji 59 lolos.
- AMI memuat config.php (password database), jadi jangan dibagikan.
- Harga resmi us-east-1: ALB $0.0225/jam, LCU $0.008/jam, IPv4 publik $0.005/jam per alamat (ALB memakai 2).

## Tahap 9: SEBAGIAN (2026-12-24)

- ASG `lostfound-asg` 2/2/2 sudah dibuat dan sempat 2 target healthy (1a dan 1b). T06: login, laporan, dan foto berlaku di kedua server, 5 dan 5 dari 10 permintaan. EC2 pengembangan di-stop.
- Percobaan pertama batal karena sesi lab berakhir. Setelah Start Lab, ASG mengganti kedua server sendiri. Start Lab juga menyalakan lagi "Web Server 1" dan `lostfound-web-dev` (sudah di-stop lagi). CEK INI SETIAP START LAB.
- Uji 1 berhasil: recovery sekitar 1 menit 40 detik, tapi 5 dari 51 akses gagal selama sekitar 30 detik. ApacheBench 0 gagal: 3,69 req/dtk dari laptop, 133,41 dari dalam AWS. Rincian di `bukti/ringkasan-tahap-9.md`.
- Uji pembanding health check cepat TIDAK dilakukan. Pengguna memilih lanjut ke tahap 10.
- Data uji sudah dihapus. Aplikasi masih kosong, pengguna belum mengisi data.
- `infra/09-buat-asg.sh` (ASG 2/2/2, health check ELB, alarm CPU dipindah ke ASG, EC2 pengembangan di-stop) dan `infra/09-uji-recovery.sh` (terminate satu EC2, hasil ke `bukti/`). `09-buat-asg.sh` sudah jalan di akun asli.
- ApacheBench: `C:\xampp\apache\bin\ab.exe -n 200 -c 10`.
- `lab.sh start` menunggu RDS available sebelum menyalakan ASG.

## Tahap 10: BAGIAN ASISTEN SELESAI (2026-12-24), menunggu pengguna

- 10A selesai: `laporan/Laporan-Lost-Found-Kampus.docx` (dari template dosen, bagian yang belum terisi disorot kuning `[ISI: ...]`) dan `laporan/arsitektur.svg/.png`. Mulai sekarang edit file Word itu langsung, jangan dibuat ulang, karena pengguna mengisinya.
- Nama file screenshot dan lokasi Console-nya ada di Lampiran F laporan. Simpan di `bukti/`.
- Estimasi dari harga resmi: 1 bulan penuh USD 63.46, 10 hari penuh USD 20.86, rencana hemat USD 7.29. Biaya aktual belum ada, jangan dikarang. API Cost Explorer ditagih per panggilan, jadi pengguna membaca angkanya di halaman lab.
- Bukti: 13 gambar di `bukti/` dari keluaran AWS CLI asli dan browser (teksnya di `bukti/cli/`, IP rumah dan ID akun disamarkan), sudah ditempel di Lampiran F. Belum ada `E02-budget.png` dan `T10-cleanup.png`.
- Koreksi laporan: alarm `lostfound-target-tidak-sehat` berbunyi 16:25:38 karena data 16:22 (dua server baru belum sehat), BUKAN karena uji terminate 16:24. Saat uji, yang turun adalah HealthyHostCount (2, 1, 2).
- Data contoh di web atas izin pengguna, JANGAN DIHAPUS: laporan 43 sampai 46 dan satu klaim menunggu di laporan 44. Akun tambahan `mahasiswa.dua@example.com`.
- Presentasi 11 slide dengan catatan bicara 7 menit: https://claude.ai/artifact/1S4zbZgsVBbPr4gWCVAAJh (privat). Yang kosong: nama dan NIM di sampul, biaya aktual di slide 9.
- `bin/buat-zip.sh` membuat ZIP source dan bukti di `pengumpulan/` (diabaikan Git) setelah memeriksa rahasia. Jalankan ulang setelah E02 dan T10 ada.
- `infra/10-hapus-semua.sh`: mode daftar sudah dicoba dan lengkap. Mode `--hapus` BELUM PERNAH dijalankan. Jalankan hanya setelah semua bukti ada dan pengguna mengizinkan.

## Tampilan baru (2026-12-24): SUDAH TAYANG DI AWS LEWAT ALB

- `public/login.php` dan `public/daftar.php` terpisah. Beranda baru: hero dengan lensa yang mengikuti kursor, kategori bergambar, contoh skor Jaccard, contoh pemeriksaan klaim. Interaksi ada di `public/assets/app.js`.
- Animasi (tema: cahaya yang mencari): lensa menyapu foto saat beranda dibuka, foto menyala bergiliran, filter status tanpa muat ulang (fetch, kartunya bergeser), foto dipindai lalu labelnya keluar, permainan "jadi admin" untuk tiga klaim, kata berganti di ajakan. Semua berhenti sendiri dan mati kalau pengguna memilih "kurangi gerakan".
- Latar `public/assets/latar.js` (canvas) hanya di bagian bawah beranda, tidak di foto utama: barang melayang. Diklik berarti ketemu: cincin dan centang muncul, barangnya hilang, sekitar 6 detik kemudian barang lain masuk dari tepi. Atas permintaan pengguna tidak ada tombol jeda atau fitur mencari pasangan.
- Foto pertama dibuka dengan cahaya putih yang menyebar dari tengah dan menyalakan lampu meja di foto (`public/assets/img/lampu.svg`, posisinya mengikuti `hero.webp`: kalau fotonya diganti, file ini harus dibuat ulang).
- Di atas footer semua halaman ada rak loker yang bisa digeser ke kiri dan kanan (`public/assets/loker.svg`, gambar buatan sendiri).
- CSP ditambah `connect-src 'self'` di `app/bootstrap.php` untuk filter status.
- Foto CC0 di `public/assets/img/`, sumbernya di `KREDIT-GAMBAR.md`.
- Skill Impeccable (v4.13.20) ada di `.claude/skills/impeccable` atas permintaan pengguna: hanya panduan, hook dan program pengunduhnya tidak dipasang atau dijalankan. Diabaikan Git.
- CSP tidak mengizinkan atribut style di HTML. Ubah gaya lewat kelas atau lewat `el.style` di JavaScript.
- Sudah di `lostfound-web-dev`: uji alur 64 lulus 0 gagal, foto asli S3 + Rekognition lolos, 5 halaman di browser tanpa galat. AMI `ami-0de1e46739f45f7b3`, Launch Template versi 2 (default). AMI lama `ami-040ad0d2b6e60ad01` (versi 1) disimpan untuk kembali ke desain lama.
- **Instance refresh DITOLAK Learner Lab** (`autoscaling:StartInstanceRefresh`, explicit deny). Gantinya: ASG 2 -> 4 -> 2, semua akses selama proses 200 (216 + 33). Server sekarang `i-00157815c94ae3e90` (1a) dan `i-00d78fb58b52fa9da` (1b), versi 3. `lostfound-web-dev` dan "Web Server 1" di-stop.
- `infra/09-ganti-server.sh` mengotomatiskan cara itu. Sudah dijalankan utuh: 53 dari 53 akses 200, sekitar 6 menit termasuk pembuatan AMI.
- Dashboard admin (`app/views/grafik.php`, SVG dari server): laporan per hari 14 hari, status, label terbanyak, klik status memfilter tabel. "Saring" menjadi "Filter" dengan ikon. AMI `ami-0efc675451d9599e3`, Launch Template versi 3 (default). Uji: lokal 68, EC2 64, dashboard lewat ALB lulus semua.
- Uji lewat ALB sesudah penggantian: 64 lulus 0 gagal, foto S3 dan Rekognition lolos, 5 halaman di browser tanpa galat, kedua hostname bergantian 5:5, dua alarm OK.
- ApacheBench desain baru (`bukti/apachebench-4` dan `-5`, 1 laporan): 125,53 req/dtk dari EC2 pengembangan, 3,87 dari laptop, 0 gagal. Pakai `ab -l`, karena panjang halaman berbeda menurut hostname dan tanpa `-l` dihitung gagal. Laporan Word memuat kedua hasil.
- Akun demo untuk screenshot dan presentasi, dibuat atas permintaan pengguna, JANGAN DIHAPUS: `admin.kampus@example.com` (admin) dan `mahasiswa.demo@example.com`. Password di `~/.lostfound/akun-demo`, jangan ditulis di folder proyek.
- Database berisi data asli pengguna (akun id 34, laporan "Laptop" id 26). Uji hanya boleh menghapus akun `@example.com` buatannya sendiri.
- Unggahan di atas 6 MB (`post_max_size`) ke `lapor.php` menggantung sampai 60 detik, juga lewat ALB (3 dari 3). Di browser biasa tidak terjadi karena JavaScript menolak foto di atas 5 MB lebih dulu. BELUM diperbaiki; butuh ubah PHP/Apache lalu AMI baru.

## Setup alat lokal (laptop Windows pengguna)

- Workspace: `C:\Users\Hp\OneDrive\Dokumen\CloudTechProject` (repo Git, sejauh ini hanya berisi README.md dan file ini). Karena folder ini di OneDrive dan masuk Git, jangan simpan kredensial di sini.
- Sudah ada: OpenSSH, Git 2.52, PHP 8.2.35 CLI, Composer 2.9.3, Node 20.
- AWS CLI v2.44.7 sudah di-install lewat winget (scope user) di `C:\Users\Hp\AppData\Local\Programs\Amazon\AWSCLIV2\aws.exe`. Belum ada di PATH terminal lama, jadi buka terminal baru atau pakai path lengkap.
  - Terverifikasi 2026-12-24: `aws --version` = 2.44.7, region default us-east-1. Kredensial lab belum ada (`NoCredentials`). `aws` tidak ada di PATH sesi asisten, jadi pakai path lengkap.
- Kredensial Learner Lab sudah jalan (berganti setiap sesi). Pastikan baris `[default]` ikut tersalin. Rutinitas baru setiap sesi: Win+R, `notepad %USERPROFILE%\.aws\credentials`, lalu salin blok `[default]` dari AWS Details, Ctrl+A, tempel, simpan.
- Extension di Kiro: AWS Toolkit resmi (`amazonwebservices.aws-toolkit-vscode` 4.23.0) sudah terpasang dan belum disambungkan (gunakan profil default, region us-east-1). Ada juga extension pihak ketiga `josemiguelalves.aws-cli-configure-ext`. Pengguna disarankan meng-uninstall-nya.
- Session Manager plugin belum terpasang (opsional).
- `labsuser.pem` belum di-download. Rencananya dipindah ke `C:\Users\Hp\.ssh\` dan izinnya diatur dengan icacls di tahap 4.

## Keputusan dan pertanyaan terbuka

- Cara kerja: pengguna bilang "install" dan "cek", yang dianggap memilih **opsi A**: asisten menjalankan AWS CLI dari terminal Kiro, pengguna mengambil screenshot di Console. Asisten selalu minta izin sebelum membuat, mengubah, atau menghapus resource AWS. Perintah baca boleh langsung dijalankan.

## Langkah berikutnya

1. Pengguna: `bukti/E02-budget.png` dan biaya aktual dari halaman lab, isi bagian kuning di laporan (identitas, tanggal, biaya, pernyataan AI, kontribusi), isi sampul dan slide biaya, latihan atau rekam presentasi.
2. Setelah bukti lengkap dan pengguna mengizinkan: cleanup, `T10-cleanup.png`, isi baris T10 di laporan, ulangi `bin/buat-zip.sh`.
