#!/usr/bin/env bash
# Tahap 4: satu EC2 pengembangan (t3.micro, Amazon Linux 2023, gp3 8 GB). Aman diulang.
set -euo pipefail
D="$(cd "$(dirname "$0")" && pwd)"
source "$D/_umum.sh"
pastikan_akun
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
q ec2 describe-instances --filters Name=tag:Name,Values=lostfound-web-dev Name=instance-state-name,Values=pending,running,stopping,stopped --query 'Reservations[].Instances[].[InstanceId,State.Name]' >"$T/ada" & P1=$!
q ec2 describe-subnets --filters Name=tag:Name,Values=lostfound-public-a --query 'Subnets[0].SubnetId' >"$T/subnet" & P2=$!
q ec2 describe-security-groups --filters Name=group-name,Values=lf-web-sg --query 'SecurityGroups[0].GroupId' >"$T/sg" & P3=$!
q ssm get-parameter --name /aws/service/ami-amazon-linux-latest/al2023-ami-kernel-default-x86_64 --query Parameter.Value >"$T/ami" & P4=$!
for p in $P1 $P2 $P3 $P4; do wait "$p"; done
[ ! -s "$T/ada" ] || { echo "EC2 sudah ada: $(tr '\t\n' '  ' <"$T/ada")"; exit 0; }
[ -s "$T/subnet" ] && [ -s "$T/sg" ] || { echo "Subnet atau lf-web-sg belum ada. Jalankan tahap 2 dulu."; exit 1; }

TAGS='Tags=[{Key=Name,Value=lostfound-web-dev},{Key=Project,Value=lostfound}]'
SKRIP="$D/setup-ec2.sh"; SKRIP=$(cygpath -m "$SKRIP" 2>/dev/null || echo "$SKRIP")
ID=$(q ec2 run-instances --image-id "$(<"$T/ami")" --instance-type t3.micro --count 1 --key-name vockey \
  --subnet-id "$(<"$T/subnet")" --security-group-ids "$(<"$T/sg")" --iam-instance-profile Name=LabInstanceProfile \
  --block-device-mappings 'DeviceName=/dev/xvda,Ebs={VolumeSize=8,VolumeType=gp3,Encrypted=true,DeleteOnTermination=true}' \
  --metadata-options HttpTokens=required --user-data "file://$SKRIP" \
  --tag-specifications "ResourceType=instance,$TAGS" "ResourceType=volume,$TAGS" --query 'Instances[0].InstanceId')
echo "EC2 $ID dibuat dari $(<"$T/ami"). Instalasi berjalan beberapa menit, lalu: bash infra/04-deploy.sh"
