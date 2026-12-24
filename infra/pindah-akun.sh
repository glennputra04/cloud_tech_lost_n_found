#!/usr/bin/env bash
# Bangun ulang jaringan, S3, dan RDS di akun lab BARU, TANPA memindahkan data.
# Akun lama tidak disentuh. Sebelum menjalankan: isi ~/.aws/credentials dengan kredensial akun baru.
# Pakai: bash infra/pindah-akun.sh            -> hanya menampilkan akun yang sedang aktif
#        bash infra/pindah-akun.sh ID-AKUN    -> membuat resource di akun itu
set -euo pipefail
D="$(dirname "$0")"
source "$D/_umum.sh"
AKTIF=$(q sts get-caller-identity --query Account) || { echo "Kredensial tidak valid atau kedaluwarsa."; exit 1; }
echo "Akun kredensial sekarang : $AKTIF"
echo "Akun yang dipakai skrip  : ${AKUN_LAB:-belum diisi}"
[ $# -gt 0 ] || { echo "Untuk membuat semuanya di akun $AKTIF: bash infra/pindah-akun.sh $AKTIF"; exit 0; }
[ "$1" = "$AKTIF" ] || { echo "ID $1 tidak sama dengan akun kredensial. Dibatalkan."; exit 1; }

mkdir -p "$(dirname "$AKUN_FILE")"
[ -z "$AKUN_LAB" ] || [ "$AKUN_LAB" = "$1" ] || printf '%s' "$AKUN_LAB" >"$AKUN_FILE.sebelumnya"
printf '%s' "$1" >"$AKUN_FILE"
bash "$D/02-buat-jaringan.sh"
bash "$D/03-buat-storage.sh"
echo "Tunggu RDS available (bash infra/lab.sh status), lalu: bash infra/04-buat-ec2.sh dan bash infra/04-deploy.sh"
