#!/usr/bin/env bash
# Tahap 9: Auto Scaling Group 2 EC2 di 2 AZ, terhubung ke Target Group. Aman diulang.
# Alarm CPU diarahkan ke ASG. EC2 pengembangan dilepas dari ALB lalu di-stop (maksimal 2 EC2 menyala).
set -euo pipefail
source "$(dirname "$0")/_umum.sh"
pastikan_akun
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
q elbv2 describe-target-groups --query "TargetGroups[?TargetGroupName=='lostfound-tg'].TargetGroupArn | [0]" >"$T/tg" & P1=$!
q elbv2 describe-load-balancers --query "LoadBalancers[?LoadBalancerName=='lostfound-alb'].State.Code | [0]" >"$T/alb" & P2=$!
q rds describe-db-instances --query "DBInstances[?DBInstanceIdentifier=='lostfound-db'].DBInstanceStatus | [0]" >"$T/rds" & P3=$!
q ec2 describe-images --owners self --filters Name=tag:Project,Values=lostfound --query 'reverse(sort_by(Images,&CreationDate))[0].State' >"$T/ami" & P4=$!
q ec2 describe-subnets --filters 'Name=tag:Name,Values=lostfound-public-*' --query 'join(`,`,Subnets[].SubnetId)' >"$T/sub" & P5=$!
q ec2 describe-instances --filters Name=tag:Name,Values=lostfound-web-dev Name=instance-state-name,Values=pending,running --query 'Reservations[0].Instances[0].InstanceId' >"$T/dev" & P6=$!
q autoscaling describe-auto-scaling-groups --query "AutoScalingGroups[?AutoScalingGroupName=='lostfound-asg'].AutoScalingGroupName | [0]" >"$T/asg" & P7=$!
for p in $P1 $P2 $P3 $P4 $P5 $P6 $P7; do wait "$p"; done
TG=$(<"$T/tg") DEV=$(<"$T/dev")
# Database mati membuat semua server dianggap tidak sehat, lalu ASG menggantinya terus-menerus.
[ "$(<"$T/alb")" = active ] || { echo "ALB belum active."; exit 1; }
[ "$(<"$T/rds")" = available ] || { echo "RDS belum available."; exit 1; }
[ "$(<"$T/ami")" = available ] || { echo "AMI belum available."; exit 1; }

if [ -s "$T/asg" ]; then echo "ASG lostfound-asg sudah ada."; else
  q autoscaling create-auto-scaling-group --auto-scaling-group-name lostfound-asg \
    --launch-template 'LaunchTemplateName=lostfound-lt,Version=$Default' --min-size 2 --desired-capacity 2 --max-size 2 \
    --vpc-zone-identifier "$(<"$T/sub")" --target-group-arns "$TG" --health-check-type ELB --health-check-grace-period 120 \
    --tags Key=Project,Value=lostfound,PropagateAtLaunch=true Key=Name,Value=lostfound-web-asg,PropagateAtLaunch=true
  echo "ASG lostfound-asg dibuat: min 2, desired 2, max 2"
fi
q cloudwatch put-metric-alarm --alarm-name lostfound-cpu-tinggi --alarm-description "CPU web server di atas 70 persen selama 5 menit" \
  --namespace AWS/EC2 --metric-name CPUUtilization --dimensions Name=AutoScalingGroupName,Value=lostfound-asg \
  --statistic Average --period 300 --evaluation-periods 1 --threshold 70 \
  --comparison-operator GreaterThanThreshold --treat-missing-data notBreaching
if [ -n "$DEV" ]; then
  q elbv2 deregister-targets --target-group-arn "$TG" --targets "Id=$DEV"
  q ec2 stop-instances --instance-ids "$DEV" --query 'StoppingInstances[0].CurrentState.Name' >/dev/null
  echo "EC2 pengembangan $DEV dilepas dari ALB dan di-stop"
fi
