#!/usr/bin/env bash
# Hapus aturan sementara port 80 dari IP mahasiswa. Setelah ini web hanya bisa dibuka lewat ALB.
set -euo pipefail
source "$(dirname "$0")/_umum.sh"
pastikan_akun
SG=$(q ec2 describe-security-groups --filters Name=group-name,Values=lf-web-sg --query 'SecurityGroups[0].GroupId')
R=$(q ec2 describe-security-group-rules --filters Name=group-id,Values="$SG" --query "SecurityGroupRules[?!IsEgress && Description=='sementara-hapus-di-tahap-7'].SecurityGroupRuleId")
[ -n "$R" ] || { echo "Aturan sementara sudah tidak ada."; exit 0; }
q ec2 revoke-security-group-ingress --group-id "$SG" --security-group-rule-ids $R >/dev/null
echo "Dihapus: $R"
