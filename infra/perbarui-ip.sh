#!/usr/bin/env bash
# Ganti IP laptop di aturan masuk lf-web-sg (dipakai saat pindah Wi-Fi).
# Hanya aturan milik mahasiswa yang diganti: ssh-mahasiswa dan sementara-hapus-di-tahap-7.
set -euo pipefail
source "$(dirname "$0")/_umum.sh"
pastikan_akun
IPKU="${1:-$(curl -s --max-time 10 https://checkip.amazonaws.com)}"
[[ "$IPKU" =~ ^([0-9]{1,3}\.){3}[0-9]{1,3}$ ]] || { echo "IP laptop tidak terbaca: '$IPKU'"; exit 1; }
VPC=$(q ec2 describe-vpcs --filters Name=tag:Name,Values=lostfound-vpc --query 'Vpcs[0].VpcId')
SG=$(q ec2 describe-security-groups --filters Name=vpc-id,Values="$VPC" Name=group-name,Values=lf-web-sg --query 'SecurityGroups[0].GroupId')
[ -n "$SG" ] || { echo "lf-web-sg belum ada."; exit 1; }
ATURAN=$(q ec2 describe-security-group-rules --filters Name=group-id,Values="$SG" --query "SecurityGroupRules[?!IsEgress && (Description=='ssh-mahasiswa' || Description=='sementara-hapus-di-tahap-7')].[SecurityGroupRuleId,FromPort,CidrIpv4,Description]")
[ -n "$ATURAN" ] || { echo "Tidak ada aturan IP mahasiswa."; exit 0; }
while IFS=$'\t' read -r id port cidr ket; do
  [ "$cidr" != "$IPKU/32" ] || { echo "Port $port sudah memakai $IPKU"; continue; }
  q ec2 modify-security-group-rules --group-id "$SG" --security-group-rules "SecurityGroupRuleId=$id,SecurityGroupRule={IpProtocol=tcp,FromPort=$port,ToPort=$port,CidrIpv4=$IPKU/32,Description=$ket}" >/dev/null
  echo "Port $port: $cidr -> $IPKU/32"
done <<<"$ATURAN"
