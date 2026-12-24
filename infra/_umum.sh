# Dipakai bersama oleh skrip lain (source infra/_umum.sh)
export MSYS_NO_PATHCONV=1 AWS_PAGER="" AWS_DEFAULT_REGION=us-east-1
# ID akun lab yang boleh diubah oleh skrip, disimpan di luar Git. Pindah akun: ganti isi file ini.
AKUN_FILE="${AKUN_FILE:-$HOME/.lostfound/akun-lab}"
AKUN_LAB=$(tr -d '[:space:]' <"$AKUN_FILE" 2>/dev/null || true)
AWS_BIN="${AWS_BIN:-$(command -v aws || echo "$LOCALAPPDATA/Programs/Amazon/AWSCLIV2/aws.exe")}"

# Hasil teks tanpa \r (Windows) dan "None" dianggap kosong
q() { local o; o=$("$AWS_BIN" "$@" --output text) || return 1; o=${o//$'\r'/}; [ "$o" = None ] && o=""; printf '%s' "$o"; }

pastikan_akun() {
  local a; a=$(q sts get-caller-identity --query Account) || { echo "Kredensial lab tidak valid atau kedaluwarsa."; exit 1; }
  [ -n "$AKUN_LAB" ] || { echo "Isi dulu ID akun lab di $AKUN_FILE (kredensial sekarang milik akun $a)."; exit 1; }
  [ "$a" = "$AKUN_LAB" ] || { echo "Akun $a bukan akun lab ($AKUN_LAB). Dibatalkan."; exit 1; }
}
