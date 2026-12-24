# Panduan Menjalankan Lab

Ingin memahami cara kerja proyeknya dulu? Baca `PENJELASAN.md`.

Panduan singkat untuk menyalakan, menghentikan, dan memindahkan proyek UniSeek. Nama aplikasinya UniSeek (Uni dari universitas, Seek berarti mencari). Nama resource di AWS tetap memakai awalan `lostfound-`, karena skrip bergantung pada nama itu.

## Cara menjalankan perintah

Buka folder proyek di VS Code atau Kiro, lalu **Terminal > New Terminal**. Ketik ini sekali setiap membuka terminal baru:

```powershell
Set-Alias gitbash "C:\Program Files\Git\bin\bash.exe"
```

Setelah itu semua perintah di bawah bisa dipakai apa adanya.

## 1. Setiap mulai sesi

1. Di Learner Lab klik **Start Lab**, tunggu sampai lampunya hijau.
2. Tekan **Win + R**, jalankan `notepad %USERPROFILE%\.aws\credentials`.
3. Di Learner Lab buka **AWS Details**, klik **Show** di sebelah AWS CLI. Salin semuanya, termasuk baris `[default]`.
4. Di Notepad: **Ctrl+A**, **Ctrl+V**, **Ctrl+S**.
5. Nyalakan semuanya:

   ```powershell
   gitbash infra/lab.sh start
   ```

6. Tunggu beberapa menit, lalu cek:

   ```powershell
   gitbash infra/lab.sh status
   ```

   Kalau `start` tadi bilang ASG belum dinyalakan, tunggu RDS `available`, lalu jalankan `start` sekali lagi. Kedua web server baru dibuat setelah itu.

   Siap dipakai kalau RDS `available` dan baris ASG menampilkan `2 2 2 2`.

7. Kalau muncul "EC2 di luar proyek sedang menyala", itu server lama yang ikut hidup saat Start Lab. Matikan lewat Console: **EC2 > Instances > Web Server 1 > Instance state > Stop**. Matikan juga `lostfound-web-dev` dengan cara yang sama kalau sedang tidak dipakai.

### Kalau ALB sudah dihapus

Ikuti langkah 1 sampai 4 di atas, lalu:

1. `gitbash infra/lab.sh start` untuk menyalakan database.
2. Ulangi `gitbash infra/lab.sh status` sampai RDS `available`.
3. `gitbash infra/08-buat-alb.sh` untuk membuat ALB. Alamat web yang baru muncul di baris terakhir.
4. `gitbash infra/lab.sh start` sekali lagi untuk membuat kedua web server.
5. Ulangi `gitbash infra/08-cek-alb.sh` sampai kedua target `healthy` dan akses web `HTTP 200`.

Alamat webnya berubah, jadi ganti juga di laporan, presentasi, dan screenshot yang memuat alamat lama.

## 2. Setiap selesai bekerja

**Berhenti biasa.** Alamat web tetap sama. Sisa biaya sekitar USD 0,9 per hari:

```powershell
gitbash infra/lab.sh stop
```

**Berhenti paling hemat.** ALB ikut dihapus, jadi alamat web berubah. Sisa biaya sekitar USD 0,1 per hari untuk disk database, disk EC2, dan AMI:

```powershell
gitbash infra/08-hapus-alb.sh
gitbash infra/lab.sh stop
```

Data aman di kedua cara. Angkanya estimasi dari harga resmi, bukan tagihan. Biaya baru berhenti sepenuhnya setelah cleanup di bagian 7.

**Jangan mengandalkan tombol End Lab saja.** RDS tetap menyala dan ditagih walaupun sesi lab habis.

| Resource | Setelah di-stop |
|---|---|
| 2 EC2 milik ASG | Dihapus, lalu dibuat baru dari AMI saat `start`. Data aman karena ada di RDS dan S3 |
| EC2 `lostfound-web-dev` | Biaya server berhenti, disk tetap ditagih |
| RDS | Tinggal biaya storage. AWS menyalakannya lagi setelah 7 hari |
| S3 | Tidak perlu di-stop |
| ALB (mulai tahap 8) | Tidak bisa di-stop. Hapus dengan `gitbash infra/08-hapus-alb.sh`, buat lagi dengan `gitbash infra/08-buat-alb.sh` (alamatnya berubah) |

Data tidak hilang saat di-stop. Kalau muncul pesan RDS belum bisa di-stop, tunggu beberapa menit lalu ulangi.

## 3. Pindah Wi-Fi atau web tidak bisa dibuka

SSH ke EC2 hanya diizinkan dari IP laptopmu. Web lewat ALB tidak terpengaruh. Kalau IP berubah:

```powershell
gitbash infra/perbarui-ip.sh
```

Kalau browser menampilkan peringatan situs tidak aman, itu karena proyek ini memakai HTTP, bukan HTTPS. Pastikan alamatnya diawali `http://`, lalu pilih lanjutkan ke situs.

## Membuat akun admin

1. Daftar akun biasa lewat halaman **Login** di web.
2. Jalankan perintah ini dengan email yang tadi didaftarkan:

   ```powershell
   gitbash infra/jadikan-admin.sh email-kamu@contoh.com
   ```

Menu **Admin** langsung muncul setelah halaman dimuat ulang. Di akun lab baru, langkah ini perlu diulang.

## 4. Ganti akun lab, tanpa backup

Semua resource dibuat ulang di akun baru. **Akun pengguna, laporan, klaim, dan foto dari akun lama tidak ikut**, jadi aplikasinya mulai kosong. Kode aman karena ada di laptop.

1. **Selagi masih bisa masuk ke akun lama**, simpan semua screenshot dan bukti biaya. Lalu jalankan `gitbash infra/lab.sh stop`.
2. Start Lab di akun baru, lalu isi kredensialnya seperti bagian 1 langkah 2 sampai 4.
3. Lihat akun mana yang sedang aktif. Perintah ini tidak membuat apa pun:

   ```powershell
   gitbash infra/pindah-akun.sh
   ```

4. Pastikan ID-nya memang akun baru, lalu buat jaringan, S3, dan RDS:

   ```powershell
   gitbash infra/pindah-akun.sh ID-AKUN-BARU
   ```

5. Di akun baru, buka **AWS Details > Download PEM**. Simpan sebagai `C:\Users\Hp\.ssh\labsuser.pem`, menggantikan yang lama.
6. Tunggu sampai `gitbash infra/lab.sh status` menampilkan RDS `available`, lalu:

   ```powershell
   gitbash infra/04-buat-ec2.sh
   gitbash infra/04-deploy.sh
   ```

   Kalau deploy bilang instalasi belum selesai, tunggu 1-2 menit lalu ulangi.
7. Buat AMI, ALB, dan Auto Scaling Group:

   ```powershell
   gitbash infra/08-buat-ami.sh
   gitbash infra/08-buat-alb.sh
   gitbash infra/08-cek-alb.sh
   ```

   Ulangi `08-cek-alb.sh` sampai AMI `available` dan ALB `active`, lalu:

   ```powershell
   gitbash infra/09-buat-asg.sh
   gitbash infra/08-tutup-akses-langsung.sh
   ```

Catatan:

- Tanya dosen dulu apakah boleh ganti akun, terutama kalau akunnya milik orang lain.
- Biaya di kedua akun perlu dilaporkan.
- Resource di akun lama tidak ikut terhapus. Kalau akun lama tidak dipakai lagi, jalankan cleanup di bagian 7 **sebelum** mengganti kredensial.
- Bucket di akun baru punya nama berbeda. Skrip deploy mencarinya sendiri.

## 5. Daftar skrip

| Skrip | Fungsi |
|---|---|
| `infra/lab.sh status`, `stop`, `start` | Lihat, hentikan, atau nyalakan semuanya |
| `infra/perbarui-ip.sh` | Perbarui IP laptop di security group |
| `infra/pindah-akun.sh` | Bangun ulang di akun baru, tanpa data |
| `infra/02-buat-jaringan.sh`, `02-cek-jaringan.sh` | VPC, subnet, security group |
| `infra/03-buat-storage.sh`, `03-cek-storage.sh` | S3 dan RDS |
| `infra/04-buat-ec2.sh`, `04-deploy.sh` | Server web dan pengiriman aplikasi |
| `infra/jadikan-admin.sh` | Jadikan akun terdaftar sebagai admin |
| `infra/08-buat-ami.sh` | AMI dan Launch Template. Ulangi setiap kali aplikasi berubah |
| `infra/08-buat-alb.sh`, `08-cek-alb.sh` | ALB, Target Group, alarm, dan pemeriksaannya |
| `infra/08-tutup-akses-langsung.sh` | Web hanya bisa dibuka lewat ALB |
| `infra/08-hapus-alb.sh` | Hapus ALB supaya tidak ditagih |
| `infra/09-buat-asg.sh` | Auto Scaling Group dengan 2 web server |
| `infra/09-ganti-server.sh` | Mengganti kedua web server dengan AMI terbaru |
| `infra/09-uji-recovery.sh` | **Menghapus satu web server** untuk menguji pemulihan. Hasilnya masuk ke `bukti/` |
| `infra/07-buat-alarm.sh` | Alarm CPU untuk EC2 pengembangan. Setelah ada ASG, alarmnya diatur `09-buat-asg.sh` |
| `infra/07-cek-keamanan.sh` | Tinjauan keamanan, hanya membaca |
| `infra/10-hapus-semua.sh` | Cleanup akhir. Tanpa opsi hanya menampilkan daftar, dengan `--hapus` **menghapus semuanya** |
| `bin/buat-zip.sh` | ZIP source dan bukti ke folder `pengumpulan/`, setelah memeriksa tidak ada rahasia. Ulangi setiap isinya berubah |

Skrip `buat` aman dijalankan ulang: resource yang sudah ada tidak dibuat dua kali.

## Mengubah tampilan

Kedua web server dibuat dari AMI, jadi perubahan kode harus masuk ke AMI baru:

1. Di Console, nyalakan `lostfound-web-dev` (**EC2 > Instances > Instance state > Start**).
2. Kalau menambah kelas Tailwind, jalankan `npm run css`.
3. Kirim kode dan buat AMI:

   ```powershell
   gitbash infra/04-deploy.sh
   gitbash infra/08-buat-ami.sh
   ```

4. Tunggu AMI `available` (`gitbash infra/08-cek-alb.sh`).
5. Ganti kedua server, beberapa menit. ASG naik sementara ke 4 server, lalu kembali ke 2 dan server lama dihapus:

   ```powershell
   gitbash infra/09-ganti-server.sh
   ```

   Tombol **Instance refresh** di Console tidak bisa dipakai karena ditolak Learner Lab.
6. Stop lagi `lostfound-web-dev`.

## 6. File rahasia

Jangan dikirim ke siapa pun, dan jangan dimasukkan ke folder proyek, Git, atau screenshot:

- `C:\Users\Hp\.aws\credentials`: kredensial lab, berganti setiap sesi
- `C:\Users\Hp\.lostfound\`: password database dan ID akun lab
- `C:\Users\Hp\.ssh\labsuser.pem`: kunci SSH

## 7. Cleanup setelah dinilai

**Menghapus semuanya secara permanen, termasuk isi database dan foto.** Lakukan setelah semua bukti tersimpan dan laporan lengkap.

1. Ambil screenshot biaya dari halaman lab, simpan sebagai `bukti/E02-budget.png`.
2. Lihat dulu apa yang akan dihapus. Perintah ini tidak menghapus apa pun:

   ```powershell
   gitbash infra/10-hapus-semua.sh
   ```

3. Kalau daftarnya sudah benar, jalankan ini dan ketik `HAPUS` saat diminta. Perkiraannya 10 sampai 20 menit, paling lama di RDS:

   ```powershell
   gitbash infra/10-hapus-semua.sh --hapus
   ```

4. Kalau berhenti di tengah jalan, jalankan lagi perintah yang sama. Skrip melanjutkan dari sisanya.
5. Screenshot hasil akhirnya untuk `bukti/T10-cleanup.png`, periksa Region lain di Console, lalu catat budget akhir.

EC2 "Web Server 1" bukan bagian proyek, jadi tidak ikut dihapus.
