#!/usr/bin/env bash
# Tahap 7: alarm CPU untuk EC2 pengembangan (> 70% selama 5 menit). Aman diulang.
# Tahap 9 mengarahkan alarm yang sama ke Auto Scaling Group. Alarm ALB dibuat di tahap 8.
set -euo pipefail
source "$(dirname "$0")/_umum.sh"
pastikan_akun
ID=$(q ec2 describe-instances --filters Name=tag:Name,Values=lostfound-web-dev Name=instance-state-name,Values=pending,running,stopping,stopped --query 'Reservations[0].Instances[0].InstanceId')
[ -n "$ID" ] || { echo "EC2 lostfound-web-dev belum ada."; exit 1; }
q cloudwatch put-metric-alarm --alarm-name lostfound-cpu-tinggi \
  --alarm-description "CPU web server di atas 70 persen selama 5 menit" \
  --namespace AWS/EC2 --metric-name CPUUtilization --dimensions "Name=InstanceId,Value=$ID" \
  --statistic Average --period 300 --evaluation-periods 1 --threshold 70 \
  --comparison-operator GreaterThanThreshold --treat-missing-data notBreaching --tags Key=Project,Value=lostfound
q cloudwatch describe-alarms --alarm-names lostfound-cpu-tinggi --query 'MetricAlarms[0].[AlarmName,MetricName,ComparisonOperator,Threshold,Period,StateValue]'; echo
