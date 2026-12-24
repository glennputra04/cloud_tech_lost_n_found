#!/usr/bin/env bash
# Hapus ALB supaya tidak ditagih. Target Group, AMI, dan Launch Template tetap ada.
# Buat lagi dengan 08-buat-alb.sh. Alamat DNS-nya akan berbeda.
set -euo pipefail
source "$(dirname "$0")/_umum.sh"
pastikan_akun
ALB=$(q elbv2 describe-load-balancers --query "LoadBalancers[?LoadBalancerName=='lostfound-alb'].LoadBalancerArn | [0]")
[ -n "$ALB" ] || { echo "ALB sudah tidak ada."; exit 0; }
q elbv2 delete-load-balancer --load-balancer-arn "$ALB"
q cloudwatch delete-alarms --alarm-names lostfound-target-tidak-sehat
echo "ALB dan alarmnya dihapus."
