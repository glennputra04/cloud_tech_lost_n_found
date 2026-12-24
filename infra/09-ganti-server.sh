#!/usr/bin/env bash
# Mengganti kedua web server dengan AMI terbaru: 2 -> 4 server, tunggu sehat, kembali ke 2 (server lama dihapus).
# Instance refresh ditolak Learner Lab, jadi caranya lewat jumlah server. Jalankan setelah 08-buat-ami.sh.
set -euo pipefail
source "$(dirname "$0")/_umum.sh"
pastikan_akun
G=lostfound-asg; MULAI=$SECONDS
V=$(q ec2 describe-launch-templates --launch-template-names lostfound-lt --query 'LaunchTemplates[0].DefaultVersionNumber')
AMI=$(q ec2 describe-launch-template-versions --launch-template-name lostfound-lt --versions "$V" --query 'LaunchTemplateVersions[0].LaunchTemplateData.ImageId')
[ "$(q ec2 describe-images --image-ids "$AMI" --query 'Images[0].State')" = available ] || { echo "AMI $AMI belum available. Coba lagi beberapa menit."; exit 1; }
TG=$(q elbv2 describe-target-groups --names lostfound-tg --query 'TargetGroups[0].TargetGroupArn')
sehat() { q elbv2 describe-target-health --target-group-arn "$TG" --query 'length(TargetHealthDescriptions[?TargetHealth.State==`healthy`])'; }
server() { q autoscaling describe-auto-scaling-groups --auto-scaling-group-names $G --query "length(AutoScalingGroups[0].Instances[$1])"; }
BARU="?LaunchTemplate.Version=='$V' && LifecycleState=='InService'"
[ "$(server '')" = 2 ] || { echo "ASG harus berisi tepat 2 server dulu."; exit 1; }
[ "$(server "$BARU")" = 0 ] || { echo "Sudah ada server dengan versi $V. Tidak ada yang diganti."; exit 0; }

q autoscaling update-auto-scaling-group --auto-scaling-group-name $G --min-size 2 --max-size 4 --desired-capacity 4
echo "Menambah 2 server versi $V ..."
until [ "$(sehat)" = 4 ] && [ "$(server "$BARU")" = 2 ]; do
  [ $((SECONDS-MULAI)) -lt 600 ] || { echo "Belum 4 server sehat dalam 10 menit. ASG dibiarkan 4 supaya server lama tidak terhapus: periksa Target Group."; exit 1; }
  sleep 8
done
echo "4 server sehat. Melepas 2 server lama ..."
q autoscaling update-auto-scaling-group --auto-scaling-group-name $G --min-size 2 --max-size 2 --desired-capacity 2
until [ "$(server '')" = 2 ]; do
  [ $((SECONDS-MULAI)) -lt 1500 ] || { echo "Server lama belum lepas, periksa tab Activity di ASG."; exit 1; }
  sleep 10
done
[ "$(server "$BARU")" = 2 ] || { echo "PERHATIAN: masih ada server versi lama."; exit 1; }
echo "Selesai: kedua server memakai versi $V ($AMI), $(( (SECONDS-MULAI)/60 )) menit."
