#!/usr/bin/env bash
# Status AMI, ALB, target, alarm, dan akses web. Hanya membaca.
set -uo pipefail
source "$(dirname "$0")/_umum.sh"
pastikan_akun
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
{ echo "AMI       $(q ec2 describe-images --owners self --filters Name=tag:Project,Values=lostfound --query 'reverse(sort_by(Images,&CreationDate))[0].[ImageId,Name,State]' | tr '\t' ' ')"
  echo "Template  $(q ec2 describe-launch-template-versions --launch-template-name lostfound-lt --versions '$Default' --query 'LaunchTemplateVersions[0].[LaunchTemplateData.ImageId,LaunchTemplateData.InstanceType,VersionNumber]' 2>/dev/null | tr '\t' ' ')"; } >"$T/1" &
{ read -r st dns <<<"$(q elbv2 describe-load-balancers --query "LoadBalancers[?LoadBalancerName=='lostfound-alb'] | [0].[State.Code,DNSName]")"
  echo "ALB       ${st:-belum ada} ${dns:-}"
  [ -z "${dns:-}" ] || for h in "" health.php; do echo "Akses     http://$dns/$h -> HTTP $(curl -s -o /dev/null -w '%{http_code}' --max-time 15 "http://$dns/$h")"; done; } >"$T/2" &
{ tg=$(q elbv2 describe-target-groups --query "TargetGroups[?TargetGroupName=='lostfound-tg'].TargetGroupArn | [0]")
  [ -z "$tg" ] || q elbv2 describe-target-health --target-group-arn "$tg" --query 'TargetHealthDescriptions[].[Target.Id,Target.AvailabilityZone,TargetHealth.State,TargetHealth.Reason]' | sed 's/^/Target    /; s/\t/ /g'; echo; } >"$T/3" &
{ q cloudwatch describe-alarms --alarm-name-prefix lostfound- --query 'MetricAlarms[].[AlarmName,StateValue]' | sed 's/^/Alarm     /; s/\t/ /g'; echo; } >"$T/4" &
wait; cat "$T"/[1-4]
