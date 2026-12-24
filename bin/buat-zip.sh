#!/usr/bin/env bash
# Membuat ZIP source dan ZIP bukti untuk dikumpulkan, di folder pengumpulan/. Ulangi setiap kali isinya berubah.
# Berhenti tanpa membuat ZIP kalau ada password, kredensial, atau IP rumah di dalamnya.
set -euo pipefail
cd "$(dirname "$0")/.."
TAR=/c/Windows/System32/tar.exe
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
S="$T/source-lost-found-kampus" B="$T/bukti-lost-found-kampus"
mkdir -p "$S" "$B" pengumpulan
cp -r app bin infra public sql composer.json composer.lock package.json package-lock.json config.example.php .gitignore PANDUAN.md KREDIT-GAMBAR.md "$S/"
cp -r bukti/. "$B/"; cp laporan/arsitektur.png "$B/E03-arsitektur.png"
cat >"$S/README.md" <<'R'
# UniSeek

Aplikasi PHP untuk melaporkan, mencari, dan mengklaim barang hilang di kampus. Berjalan di AWS: ALB, dua EC2 (Auto Scaling Group, dua AZ), RDS MySQL Single-AZ, S3 privat, Rekognition, dan CloudWatch.

| Folder | Isi |
|---|---|
| `public/` | Web root: halaman, CSS, JavaScript, gambar, dan `health.php` |
| `app/` | Logika aplikasi dan potongan tampilan |
| `sql/schema.sql` | Struktur database |
| `infra/` | Skrip AWS CLI untuk membuat, memeriksa, menguji, dan menghapus resource |
| `bin/` | Perintah bantu: memasang database, menjadikan admin, membuat ZIP |

Pemasangan: jalankan `composer install`, salin `config.example.php` menjadi file konfigurasi di luar web root, lalu isi nilainya. Langkah lengkap ada di `PANDUAN.md`. Password dan kredensial tidak disertakan.

High availability hanya berlaku untuk web server. Database memakai satu instance.

UniSeek adalah nama aplikasinya. Resource AWS, database, dan nama ZIP memakai nama awal proyek, `lostfound` atau `lost-found-kampus`.
R

# Pemeriksaan rahasia. Nilainya dibaca dari luar folder proyek dan tidak pernah ditampilkan.
{ cat "$HOME"/.lostfound/db-*password; echo; cut -s -d= -f2- "$HOME/.aws/credentials" 2>/dev/null || true
  grep -oE '[^[:space:]:=|]{10,}' "$HOME/.lostfound/akun-demo" 2>/dev/null | grep -v '@' || true; } | tr -d '\r' | sed 's/^ *//; s/ *$//' | awk 'length>=8' | sort -u >"$T/rahasia"
[ -s "$T/rahasia" ] || { echo "Daftar rahasia kosong, pemeriksaan tidak bisa dipercaya. Dibatalkan."; exit 1; }
KENA=$(grep -rlaFf "$T/rahasia" "$S" "$B" || true)
KENA+=$(grep -rlaE '(AKIA|ASIA)[A-Z0-9]{16}|BEGIN [A-Z ]*PRIVATE KEY' "$S" "$B" || true)
KENA+=$(find "$S" "$B" \( -name config.php -o -name '*.pem' -o -name '*.ppk' -o -name .env -o -name credentials \) || true)
[ -z "$KENA" ] || { echo "Ada rahasia di file ini, ZIP tidak dibuat:"; echo "${KENA//"$T"/}"; exit 1; }

for n in source bukti; do
  "$TAR" -a -cf "$(cygpath -w "$T/$n.zip")" -C "$(cygpath -w "$T")" "$n-lost-found-kampus"
  mv -f "$T/$n.zip" "pengumpulan/$n-lost-found-kampus.zip"
done
ls -l pengumpulan/*.zip | awk '{print $5, $NF}'
for f in E02-budget.png T10-cleanup.png; do [ -f "bukti/$f" ] || echo "Belum ada: bukti/$f"; done
