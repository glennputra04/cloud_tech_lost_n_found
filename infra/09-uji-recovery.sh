#!/usr/bin/env bash
# Uji kegagalan (T07 dan T08): terminate satu EC2, catat akses web tiap detik dan waktu pemulihan.
# Lama uji mengikuti AWS, biasanya beberapa menit. Hasil disimpan di folder bukti/.
set -uo pipefail
D="$(cd "$(dirname "$0")/.." && pwd)"
source "$D/infra/_umum.sh"
pastikan_akun
BATAS=${BATAS:-900}
WAKTU=$(date +%Y%m%d-%H%M%S); mkdir -p "$D/bukti"
AKSES="$D/bukti/recovery-$WAKTU-akses.csv"; LAP="$D/bukti/recovery-$WAKTU.txt"
catat() { echo "$(date +%H:%M:%S)  $*" | tee -a "$LAP"; }
TG=$(q elbv2 describe-target-groups --query "TargetGroups[?TargetGroupName=='lostfound-tg'].TargetGroupArn | [0]")
DNS=$(q elbv2 describe-load-balancers --query "LoadBalancers[?LoadBalancerName=='lostfound-alb'].DNSName | [0]")
[ -n "$TG" ] && [ -n "$DNS" ] || { echo "ALB atau Target Group belum ada."; exit 1; }
target() { q elbv2 describe-target-health --target-group-arn "$TG" --query 'TargetHealthDescriptions[].[Target.Id,Target.AvailabilityZone,TargetHealth.State]'; echo; }
sehat() { awk '$3=="healthy"{print $1}'; }

AWAL=$(target | sehat); [ "$(wc -w <<<"$AWAL")" -eq 2 ] || { echo "Harus ada 2 target healthy sebelum uji. Sekarang: $(wc -w <<<"$AWAL")"; exit 1; }
KORBAN=$(head -1 <<<"$AWAL"); SISA=$(tail -1 <<<"$AWAL")

# Pengunjung tiruan: buka beranda tiap detik, catat kode HTTP dan server yang menjawab
echo "waktu,http,detik,server" >"$AKSES"
( while :; do
    B=$(curl -s --max-time 5 -w '\n%{http_code},%{time_total}' "http://$DNS/index.php"); K=${B##*$'\n'}
    echo "$(date +%H:%M:%S),$K,$(grep -oE 'ip-[0-9-]+' <<<"$B" | head -1)" >>"$AKSES"; sleep 1
  done ) & PENGUNJUNG=$!
trap 'kill $PENGUNJUNG 2>/dev/null' EXIT

catat "Sebelum terminate: 2 target healthy ($KORBAN, $SISA)"
sleep 10
MULAI=$(date +%s); q ec2 terminate-instances --instance-ids "$KORBAN" --query 'TerminatingInstances[0].CurrentState.Name' >/dev/null || { catat "Terminate gagal"; exit 1; }
catat "EC2 $KORBAN di-terminate"
LEPAS="" BARU="" SELESAI=""
while [ $(($(date +%s) - MULAI)) -lt "$BATAS" ]; do
  H=$(target); S=$(sehat <<<"$H")
  if [ -z "$LEPAS" ] && ! grep -q "$KORBAN" <<<"$S"; then LEPAS=1; catat "ALB berhenti memakai $KORBAN, target tersisa $SISA: $(awk -v i="$SISA" '$1==i{print $3}' <<<"$H")"; fi
  if [ -z "$BARU" ]; then BARU=$(awk -v a="$KORBAN" -v b="$SISA" 'NF && $1!=a && $1!=b{print $1; exit}' <<<"$H"); [ -z "$BARU" ] || catat "Pengganti $BARU terdaftar di Target Group"; fi
  if [ -n "$BARU" ] && grep -q "$BARU" <<<"$S"; then SELESAI=$(($(date +%s) - MULAI)); catat "Pengganti $BARU healthy"; break; fi
  sleep 2
done
sleep 5; kill $PENGUNJUNG 2>/dev/null
[ -n "$SELESAI" ] || catat "Pengganti belum healthy setelah $BATAS detik"
{ [ -z "$SELESAI" ] || echo "Recovery time: $((SELESAI/60)) menit $((SELESAI%60)) detik (ketelitian sekitar 5-10 detik karena status dibaca berkala)"
  awk -F, 'NR>1{n++; if($2==200)ok++; else g=g" "$1"="$2; if($4)s[$4]++} END{printf "Akses web: %d dari %d berhasil (%.1f%%)\n",ok,n,n?100*ok/n:0; if(g)print "Gagal pada:"g; for(k in s)print "  dijawab "k": "s[k]" kali"}' "$AKSES"
  echo "Aktivitas ASG:"; q autoscaling describe-scaling-activities --auto-scaling-group-name lostfound-asg --max-items 4 --query 'Activities[].[StartTime,EndTime,StatusCode,Description]'; echo; } | tee -a "$LAP"
echo "Tersimpan: ${LAP#"$D/"} dan ${AKSES#"$D/"}"
