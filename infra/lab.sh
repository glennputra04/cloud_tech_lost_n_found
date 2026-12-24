#!/usr/bin/env bash
# Hentikan, nyalakan, atau lihat status semua resource proyek.
# Pakai: bash infra/lab.sh status | stop | start
# Data di RDS, disk EC2, dan S3 tetap aman saat di-stop.
set -uo pipefail
source "$(dirname "$0")/_umum.sh"
AKSI="${1:-status}"
[[ "$AKSI" =~ ^(status|stop|start)$ ]] || { echo "Pakai: bash infra/lab.sh status | stop | start"; exit 1; }
pastikan_akun
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT

# Baca semua status bersamaan. EC2 milik ASG dipisah, karena ASG yang mengaturnya.
baca() {
  local p pids=()
  q rds describe-db-instances --query "DBInstances[?DBInstanceIdentifier=='lostfound-db'].DBInstanceStatus | [0]" >"$T/rds" & pids+=($!)
  q ec2 describe-instances --filters Name=tag:Project,Values=lostfound Name=instance-state-name,Values=pending,running,stopping,stopped --query 'Reservations[].Instances[?!not_null(Tags[?Key==`aws:autoscaling:groupName`])][].[InstanceId,State.Name]' >"$T/ec2" & pids+=($!)
  q ec2 describe-instances --filters Name=instance-state-name,Values=pending,running --query 'Reservations[].Instances[?!not_null(Tags[?Key==`Project` && Value==`lostfound`])][].[InstanceId,InstanceType]' >"$T/lain" & pids+=($!)
  q autoscaling describe-auto-scaling-groups --query "AutoScalingGroups[?AutoScalingGroupName=='lostfound-asg'].[MinSize,DesiredCapacity,MaxSize,length(Instances)] | [0]" >"$T/asg" & pids+=($!)
  q elbv2 describe-load-balancers --query "LoadBalancers[?LoadBalancerName=='lostfound-alb'].State.Code | [0]" >"$T/alb" & pids+=($!)
  for p in "${pids[@]}"; do wait "$p" || { echo "Gagal membaca status dari AWS."; exit 1; }; done
}
tampil() {
  echo "RDS   : $(cat "$T/rds" | grep . || echo 'belum ada')"
  echo "EC2   : $(tr '\t\n' '  ' <"$T/ec2" | grep '[a-z]' || echo 'belum ada')"
  echo "ASG   : $(tr '\t' ' ' <"$T/asg" | grep . | sed 's/^/min desired max jumlah = /' || echo 'belum ada')"
  echo "ALB   : $(cat "$T/alb" | grep . || echo 'belum ada')"
  [ ! -s "$T/lain" ] || echo "PERHATIAN: EC2 di luar proyek sedang menyala: $(tr '\t\n' '  ' <"$T/lain")"
}

baca
RDS=$(<"$T/rds") ASG=$(<"$T/asg") ALB=$(<"$T/alb")
MENYALA=$(awk '$2=="running"{print $1}' "$T/ec2") BERHENTI=$(awk '$2=="stopped"{print $1}' "$T/ec2")
GAGAL=0; PIDS=()
bg() { "$@" >/dev/null & PIDS+=($!); }

case "$AKSI" in
status) tampil; exit 0 ;;
stop)
  # ASG dikecilkan ke 0 dulu. Kalau EC2-nya saja yang di-stop, ASG akan membuat penggantinya.
  [ -z "$ASG" ] || bg q autoscaling update-auto-scaling-group --auto-scaling-group-name lostfound-asg --min-size 0 --desired-capacity 0
  [ -z "$MENYALA" ] || bg q ec2 stop-instances --instance-ids $MENYALA --query 'StoppingInstances[].InstanceId'
  case "$RDS" in
    available) bg q rds stop-db-instance --db-instance-identifier lostfound-db --query DBInstance.DBInstanceStatus ;;
    ''|stopped|stopping) ;;
    *) echo "RDS sedang '$RDS', belum bisa di-stop. Ulangi beberapa menit lagi."; GAGAL=1 ;;
  esac ;;
start)
  # ASG menunggu RDS. Kalau database belum siap, server dianggap tidak sehat dan diganti terus-menerus.
  if [ -n "$ASG" ] && [ "$RDS" = available ]; then
    bg q autoscaling update-auto-scaling-group --auto-scaling-group-name lostfound-asg --min-size 2 --desired-capacity 2 --max-size 2
  elif [ -n "$ASG" ]; then
    echo "ASG belum dinyalakan karena RDS belum available. Jalankan start lagi setelah RDS siap."; GAGAL=1
  fi
  # Kalau sudah ada ASG, EC2 pengembangan tidak ikut dinyalakan (maksimal 2 EC2)
  [ -z "$BERHENTI" ] || [ -n "$ASG" ] || bg q ec2 start-instances --instance-ids $BERHENTI --query 'StartingInstances[].InstanceId'
  case "$RDS" in
    stopped) bg q rds start-db-instance --db-instance-identifier lostfound-db --query DBInstance.DBInstanceStatus ;;
    stopping) echo "RDS masih proses berhenti. Ulangi beberapa menit lagi."; GAGAL=1 ;;
  esac ;;
esac
for p in ${PIDS[@]+"${PIDS[@]}"}; do wait "$p" || GAGAL=1; done
[ -z "$ALB" ] || [ "$AKSI" != stop ] || echo "PERHATIAN: ALB tidak bisa di-stop dan tetap ditagih. Kalau tidak dipakai: bash infra/08-hapus-alb.sh"
baca; tampil
[ "$GAGAL" -eq 0 ] && echo "Perintah $AKSI terkirim. RDS butuh beberapa menit untuk selesai." || { echo "Ada bagian yang belum berhasil, lihat pesan di atas."; exit 1; }
