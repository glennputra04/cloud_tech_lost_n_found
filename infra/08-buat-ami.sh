#!/usr/bin/env bash
# Tahap 8a: AMI dari EC2 pengembangan, lalu Launch Template (versi baru jadi default).
# Jalankan lagi setiap kali aplikasi berubah. EC2 pengembangan di-reboot sebentar supaya isi disk konsisten.
set -euo pipefail
source "$(dirname "$0")/_umum.sh"
pastikan_akun
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
q ec2 describe-instances --filters Name=tag:Name,Values=lostfound-web-dev Name=instance-state-name,Values=running --query 'Reservations[0].Instances[0].InstanceId' >"$T/id" & P1=$!
q ec2 describe-security-groups --filters Name=group-name,Values=lf-web-sg --query 'SecurityGroups[0].GroupId' >"$T/sg" & P2=$!
q ec2 describe-launch-templates --filters Name=launch-template-name,Values=lostfound-lt --query 'LaunchTemplates[0].LaunchTemplateId' >"$T/lt" & P3=$!
for p in $P1 $P2 $P3; do wait "$p"; done
ID=$(<"$T/id") SG=$(<"$T/sg") LT=$(<"$T/lt")
[ -n "$ID" ] && [ -n "$SG" ] || { echo "EC2 lostfound-web-dev harus menyala dan lf-web-sg harus ada."; exit 1; }

NAMA="lostfound-web-$(date -u +%Y%m%d-%H%M%S)"
TAGS="Tags=[{Key=Name,Value=$NAMA},{Key=Project,Value=lostfound}]"
AMI=$(q ec2 create-image --instance-id "$ID" --name "$NAMA" --description "Lost and Found Kampus" \
  --tag-specifications "ResourceType=image,$TAGS" "ResourceType=snapshot,$TAGS" --query ImageId)
echo "AMI              $AMI ($NAMA), butuh beberapa menit"

T1='[{"Key":"Name","Value":"lostfound-web-asg"},{"Key":"Project","Value":"lostfound"}]'
DATA='{"ImageId":"'$AMI'","InstanceType":"t3.micro","KeyName":"vockey","SecurityGroupIds":["'$SG'"],
"IamInstanceProfile":{"Name":"LabInstanceProfile"},"MetadataOptions":{"HttpTokens":"required"},"Monitoring":{"Enabled":false},
"BlockDeviceMappings":[{"DeviceName":"/dev/xvda","Ebs":{"VolumeSize":8,"VolumeType":"gp3","DeleteOnTermination":true}}],
"TagSpecifications":[{"ResourceType":"instance","Tags":'$T1'},{"ResourceType":"volume","Tags":'$T1'}]}'
printf '%s' "$DATA" >"$T/lt.json"; F="file://$(cygpath -m "$T/lt.json" 2>/dev/null || echo "$T/lt.json")"
if [ -z "$LT" ]; then
  LT=$(q ec2 create-launch-template --launch-template-name lostfound-lt --launch-template-data "$F" \
    --tag-specifications 'ResourceType=launch-template,Tags=[{Key=Project,Value=lostfound}]' --query LaunchTemplate.LaunchTemplateId); V=1
else
  V=$(q ec2 create-launch-template-version --launch-template-id "$LT" --launch-template-data "$F" --query LaunchTemplateVersion.VersionNumber)
  q ec2 modify-launch-template --launch-template-id "$LT" --default-version "$V" >/dev/null
fi
echo "Launch Template  $LT versi $V"
