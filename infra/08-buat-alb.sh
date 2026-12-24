#!/usr/bin/env bash
# Tahap 8b: Target Group, ALB, listener HTTP 80, dan alarm target tidak sehat. Aman diulang.
# ALB ditagih per jam dan tidak bisa di-stop. Hapus dengan: bash infra/08-hapus-alb.sh
set -euo pipefail
source "$(dirname "$0")/_umum.sh"
pastikan_akun
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
VPC=$(q ec2 describe-vpcs --filters Name=tag:Name,Values=lostfound-vpc --query 'Vpcs[0].VpcId')
q ec2 describe-subnets --filters Name=vpc-id,Values="$VPC" 'Name=tag:Name,Values=lostfound-public-*' --query 'Subnets[].SubnetId' >"$T/sub" & P1=$!
q ec2 describe-security-groups --filters Name=vpc-id,Values="$VPC" Name=group-name,Values=lf-alb-sg --query 'SecurityGroups[0].GroupId' >"$T/sg" & P2=$!
q elbv2 describe-target-groups --query "TargetGroups[?TargetGroupName=='lostfound-tg'].TargetGroupArn | [0]" >"$T/tg" & P3=$!
q elbv2 describe-load-balancers --query "LoadBalancers[?LoadBalancerName=='lostfound-alb'].LoadBalancerArn | [0]" >"$T/alb" & P4=$!
q ec2 describe-instances --filters Name=tag:Name,Values=lostfound-web-dev Name=instance-state-name,Values=running --query 'Reservations[0].Instances[0].InstanceId' >"$T/ec2" & P5=$!
for p in $P1 $P2 $P3 $P4 $P5; do wait "$p"; done
SUBNET=$(<"$T/sub") SG=$(<"$T/sg") TG=$(<"$T/tg") ALB=$(<"$T/alb") EC2=$(<"$T/ec2")
[ "$(wc -w <<<"$SUBNET")" -eq 2 ] && [ -n "$SG" ] || { echo "2 subnet publik atau lf-alb-sg tidak ditemukan."; exit 1; }
TAG=Key=Project,Value=lostfound

if [ -z "$TG" ]; then
  TG=$(q elbv2 create-target-group --name lostfound-tg --protocol HTTP --port 80 --vpc-id "$VPC" --target-type instance \
    --health-check-path /health.php --health-check-interval-seconds 15 --health-check-timeout-seconds 5 \
    --healthy-threshold-count 2 --unhealthy-threshold-count 2 --matcher HttpCode=200 --tags $TAG --query 'TargetGroups[0].TargetGroupArn')
  q elbv2 modify-target-group-attributes --target-group-arn "$TG" --attributes Key=deregistration_delay.timeout_seconds,Value=30 >/dev/null
fi
echo "Target Group  ${TG##*:}"
# $SUBNET sengaja tanpa kutip: dua ID menjadi dua argumen
[ -n "$ALB" ] || ALB=$(q elbv2 create-load-balancer --name lostfound-alb --type application --scheme internet-facing \
  --subnets $SUBNET --security-groups "$SG" --tags $TAG --query 'LoadBalancers[0].LoadBalancerArn')
echo "ALB           ${ALB##*:}"
L=$(q elbv2 describe-listeners --load-balancer-arn "$ALB" --query 'Listeners[?Port==`80`].ListenerArn | [0]')
[ -n "$L" ] || q elbv2 create-listener --load-balancer-arn "$ALB" --protocol HTTP --port 80 \
  --default-actions "Type=forward,TargetGroupArn=$TG" --tags $TAG >/dev/null

# Sebelum ada Auto Scaling Group, EC2 pengembangan menjadi target untuk menguji ALB
ASG=$(q autoscaling describe-auto-scaling-groups --query "AutoScalingGroups[?AutoScalingGroupName=='lostfound-asg'].AutoScalingGroupName | [0]")
[ -n "$ASG" ] || [ -z "$EC2" ] || q elbv2 register-targets --target-group-arn "$TG" --targets "Id=$EC2"

q cloudwatch put-metric-alarm --alarm-name lostfound-target-tidak-sehat \
  --alarm-description "Ada web server yang gagal health check" --namespace AWS/ApplicationELB --metric-name UnHealthyHostCount \
  --dimensions "Name=LoadBalancer,Value=${ALB#*loadbalancer/}" "Name=TargetGroup,Value=${TG##*:}" \
  --statistic Maximum --period 60 --evaluation-periods 1 --threshold 1 \
  --comparison-operator GreaterThanOrEqualToThreshold --treat-missing-data notBreaching --tags $TAG
echo "Alamat        http://$(q elbv2 describe-load-balancers --load-balancer-arns "$ALB" --query 'LoadBalancers[0].DNSName')/ (siap dalam beberapa menit)"
