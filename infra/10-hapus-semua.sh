#!/usr/bin/env bash
# Cleanup akhir: menghapus SEMUA resource proyek di AWS, termasuk isi database dan foto. Tidak bisa dibatalkan.
# Pakai: bash infra/10-hapus-semua.sh           -> hanya menampilkan apa yang akan dihapus
#        bash infra/10-hapus-semua.sh --hapus   -> menghapus, setelah kamu mengetik HAPUS
# Hanya menyentuh resource bernama lostfound-* atau bertag Project=lostfound. Aman diulang kalau terputus.
set -euo pipefail
source "$(dirname "$0")/_umum.sh"
AKSI="${1:-}"
[ -z "$AKSI" ] || [ "$AKSI" = --hapus ] || { echo "Pakai: bash infra/10-hapus-semua.sh [--hapus]"; exit 1; }
pastikan_akun
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
TAG=Name=tag:Project,Values=lostfound
HIDUP=Name=instance-state-name,Values=pending,running,stopping,stopped,shutting-down

# Baca semuanya bersamaan. Satu saja gagal dibaca, skrip berhenti supaya daftarnya tidak menipu.
baca() {
  local p pids=()
  ambil() { local f=$1; shift; q "$@" >"$T/$f" & pids+=($!); }
  ambil asg autoscaling describe-auto-scaling-groups --query "AutoScalingGroups[?AutoScalingGroupName=='lostfound-asg'].AutoScalingGroupName"
  ambil alb elbv2 describe-load-balancers --query "LoadBalancers[?LoadBalancerName=='lostfound-alb'].LoadBalancerArn"
  ambil tg elbv2 describe-target-groups --query "TargetGroups[?TargetGroupName=='lostfound-tg'].TargetGroupArn"
  ambil alarm cloudwatch describe-alarms --alarm-name-prefix lostfound- --query 'MetricAlarms[].AlarmName'
  ambil ec2 ec2 describe-instances --filters $TAG $HIDUP --query 'Reservations[].Instances[].InstanceId'
  ambil lt ec2 describe-launch-templates --filters $TAG --query 'LaunchTemplates[].LaunchTemplateId'
  ambil ami ec2 describe-images --owners self --filters $TAG --query 'Images[].ImageId'
  ambil snap ec2 describe-snapshots --owner-ids self --filters $TAG --query 'Snapshots[].SnapshotId'
  ambil ebs ec2 describe-volumes --filters $TAG Name=status,Values=available --query 'Volumes[].VolumeId'
  ambil rds rds describe-db-instances --query "DBInstances[?DBInstanceIdentifier=='lostfound-db'].DBInstanceIdentifier"
  ambil rdssnap rds describe-db-snapshots --snapshot-type manual --query "DBSnapshots[?DBInstanceIdentifier=='lostfound-db'].DBSnapshotIdentifier"
  ambil rdsbak rds describe-db-instance-automated-backups --query "DBInstanceAutomatedBackups[?DBInstanceIdentifier=='lostfound-db'].DbiResourceId"
  ambil rdssub rds describe-db-subnet-groups --query "DBSubnetGroups[?DBSubnetGroupName=='lostfound-db-subnets'].DBSubnetGroupName"
  ambil s3 s3api list-buckets --query "Buckets[?starts_with(Name,'lostfound-foto-')].Name"
  ambil vpc ec2 describe-vpcs --filters $TAG --query 'Vpcs[].VpcId'
  ambil lain ec2 describe-instances --filters $HIDUP --query 'Reservations[].Instances[?!not_null(Tags[?Key==`Project` && Value==`lostfound`])][].InstanceId'
  for p in "${pids[@]}"; do wait "$p" || { echo "Gagal membaca sebagian resource. Tidak ada yang dihapus pada langkah ini."; exit 1; }; done
}
isi() { tr -s '\t\n' '  ' <"$T/$1"; }
ada() { [ -n "$(tr -d '[:space:]' <"$T/$1")" ]; }
tampil() {
  local f n; SISA=0
  while read -r f n; do
    if ada "$f"; then SISA=1; printf '  %-24s %s\n' "$n" "$(isi "$f")"; fi
  done <<'D'
asg Auto Scaling Group
alb Load Balancer
tg Target Group
alarm Alarm CloudWatch
ec2 EC2
lt Launch Template
ami AMI
snap Snapshot
ebs Volume lepas
rds Database RDS
rdssnap Snapshot RDS
rdsbak Backup RDS
rdssub Subnet group RDS
s3 Bucket S3
vpc VPC beserta isinya
D
  [ "$SISA" = 1 ] || echo "  Tidak ada."
}
# tunggu "keterangan" detik perintah... : ulangi sampai keluarannya kosong
tunggu() {
  local ket=$1 batas=$((SECONDS+$2)) o; shift 2
  echo "Menunggu $ket ..."
  until o=$("$@") && [ -z "$o" ]; do
    [ $SECONDS -lt $batas ] || { echo "$ket belum selesai. Jalankan lagi skrip ini beberapa menit lagi."; exit 1; }
    sleep 10
  done
}
# coba lagi beberapa kali, karena AWS butuh waktu melepas kartu jaringan milik ALB dan RDS
coba() {
  local i; for i in {1..20}; do "$@" >/dev/null 2>"$T/galat" && return 0; sleep 15; done
  cat "$T/galat"; echo "Gagal: ${*:2:2}. Jalankan lagi skrip ini beberapa menit lagi."; exit 1
}

baca
echo "Resource proyek di akun ini:"; tampil
if ada lain; then echo "Di luar proyek, TIDAK dihapus: EC2 $(isi lain)"; fi
[ "$SISA" = 1 ] || exit 0
if [ "$AKSI" != --hapus ]; then echo "Ini hanya daftar, belum ada yang dihapus. Untuk menghapus: tambahkan --hapus"; exit 0; fi

echo; echo "Isi database, foto, dan server akan hilang permanen. Pastikan bukti dan laporan sudah lengkap."
read -r -p "Ketik HAPUS untuk melanjutkan: " JAWAB || JAWAB=
[ "$JAWAB" = HAPUS ] || { echo "Dibatalkan, tidak ada yang dihapus."; exit 1; }

# 1. Auto Scaling Group, ALB, Target Group, alarm
sisa_asg() { q autoscaling describe-auto-scaling-groups --query "AutoScalingGroups[?AutoScalingGroupName=='lostfound-asg'].AutoScalingGroupName"; }
if ada asg; then q autoscaling delete-auto-scaling-group --auto-scaling-group-name lostfound-asg --force-delete; fi
if ada alb; then q elbv2 delete-load-balancer --load-balancer-arn "$(<"$T/alb")"; fi
if ada alarm; then q cloudwatch delete-alarms --alarm-names $(isi alarm); fi
# RDS paling lama dihapus, jadi dimulai sekarang tanpa snapshot akhir
status_rds() { q rds describe-db-instances --query "DBInstances[?DBInstanceIdentifier=='lostfound-db'].DBInstanceStatus"; }
if ada rds && [ "$(status_rds)" != deleting ]; then
  q rds delete-db-instance --db-instance-identifier lostfound-db --skip-final-snapshot --delete-automated-backups --query DBInstance.DBInstanceStatus; echo
fi
tunggu "Auto Scaling Group terhapus" 900 sisa_asg
if ada tg; then coba q elbv2 delete-target-group --target-group-arn "$(<"$T/tg")"; fi

# 2. EC2
sisa_ec2() { q ec2 describe-instances --filters $TAG $HIDUP --query 'Reservations[].Instances[].InstanceId'; }
ID=$(sisa_ec2); [ -z "$ID" ] || q ec2 terminate-instances --instance-ids $ID --query 'TerminatingInstances[].InstanceId' >/dev/null
tunggu "EC2 terhapus" 600 sisa_ec2

# 3. Launch Template, AMI, snapshot, volume
for x in $(isi lt); do q ec2 delete-launch-template --launch-template-id "$x" >/dev/null; done
for x in $(isi ami); do q ec2 deregister-image --image-id "$x" >/dev/null; done
for x in $(isi snap); do coba q ec2 delete-snapshot --snapshot-id "$x"; done
for x in $(q ec2 describe-volumes --filters $TAG Name=status,Values=available --query 'Volumes[].VolumeId'); do q ec2 delete-volume --volume-id "$x"; done

# 4. RDS
tunggu "RDS terhapus (bisa 10 menit)" 1500 status_rds
for x in $(isi rdssnap); do q rds delete-db-snapshot --db-snapshot-identifier "$x" --query DBSnapshot.Status >/dev/null; done
if ada rdssub; then coba q rds delete-db-subnet-group --db-subnet-group-name lostfound-db-subnets; fi

# 5. S3 (bucket tidak memakai versioning)
for x in $(isi s3); do "$AWS_BIN" s3 rb "s3://$x" --force --only-show-errors; done

# 6. Jaringan. Security group dihapus dari yang merujuk ke yang dirujuk.
for V in $(isi vpc); do
  for n in db web alb; do
    for x in $(q ec2 describe-security-groups --filters Name=vpc-id,Values="$V" Name=group-name,Values="lf-$n-sg" --query 'SecurityGroups[].GroupId'); do coba q ec2 delete-security-group --group-id "$x"; done
  done
  for x in $(q ec2 describe-subnets --filters Name=vpc-id,Values="$V" --query 'Subnets[].SubnetId'); do coba q ec2 delete-subnet --subnet-id "$x"; done
  for x in $(q ec2 describe-route-tables --filters Name=vpc-id,Values="$V" $TAG --query 'RouteTables[].RouteTableId'); do coba q ec2 delete-route-table --route-table-id "$x"; done
  for x in $(q ec2 describe-internet-gateways --filters Name=attachment.vpc-id,Values="$V" --query 'InternetGateways[].InternetGatewayId'); do
    coba q ec2 detach-internet-gateway --internet-gateway-id "$x" --vpc-id "$V"; coba q ec2 delete-internet-gateway --internet-gateway-id "$x"
  done
  coba q ec2 delete-vpc --vpc-id "$V"
done

echo; echo "Pemeriksaan ulang, sisa resource proyek:"; baca; tampil
[ "$SISA" = 0 ] && echo "Selesai $(date '+%d-%m-%Y %H:%M'). Ambil screenshot ini untuk bukti/T10-cleanup.png, lalu catat budget di halaman lab." || exit 1
