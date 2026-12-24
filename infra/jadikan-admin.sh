#!/usr/bin/env bash
# Jadikan akun yang sudah terdaftar di web sebagai admin.
# Pakai: bash infra/jadikan-admin.sh email@contoh.com
set -euo pipefail
source "$(dirname "$0")/_umum.sh"
[ $# -eq 1 ] || { echo "Pakai: bash infra/jadikan-admin.sh EMAIL"; exit 1; }
pastikan_akun
read -r ID IP <<<"$(q ec2 describe-instances --filters Name=tag:Project,Values=lostfound Name=instance-state-name,Values=running --query 'Reservations[0].Instances[0].[InstanceId,PublicIpAddress]')"
[ -n "${IP:-}" ] || { echo "Tidak ada EC2 proyek yang menyala."; exit 1; }
printf '%s' "$1" | ssh -i "${KUNCI:-$HOME/.ssh/labsuser.pem}" -o LogLevel=ERROR -o ConnectTimeout=10 -o StrictHostKeyChecking=accept-new \
  -o HostKeyAlias="$ID" -o UserKnownHostsFile="$HOME/.lostfound/known_hosts" "ec2-user@$IP" 'sudo php /var/www/lostfound/bin/jadikan-admin.php'
