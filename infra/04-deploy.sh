#!/usr/bin/env bash
# Kirim aplikasi ke EC2 pengembangan, tulis konfigurasi, dan pasang skema database. Aman diulang.
# Butuh kunci SSH lab: AWS Details > Download PEM, simpan sebagai ~/.ssh/labsuser.pem
set -euo pipefail
D="$(cd "$(dirname "$0")" && pwd)"
source "$D/_umum.sh"
KUNCI="${KUNCI:-$HOME/.ssh/labsuser.pem}"; RAHASIA="${RAHASIA_DIR:-$HOME/.lostfound}"
[ -f "$KUNCI" ] || { echo "Kunci SSH tidak ada: $KUNCI"; exit 1; }
[ -s "$RAHASIA/db-master-password" ] || { echo "Password database tidak ada. Jalankan tahap 3 dulu."; exit 1; }
pastikan_akun
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
q ec2 describe-instances --filters Name=tag:Name,Values=lostfound-web-dev Name=instance-state-name,Values=running --query 'Reservations[0].Instances[0].[InstanceId,PublicIpAddress]' >"$T/ec2" & P1=$!
q rds describe-db-instances --query "DBInstances[?DBInstanceIdentifier=='lostfound-db'] | [0].[DBInstanceStatus,Endpoint.Address]" >"$T/rds" & P2=$!
q s3api list-buckets --query "Buckets[?starts_with(Name,'lostfound-foto-')].Name | [0]" >"$T/s3" & P3=$!
for p in $P1 $P2 $P3; do wait "$p"; done
read -r ID IP <"$T/ec2" || true; read -r RDS HOST <"$T/rds" || true; BUCKET=$(<"$T/s3")
[ -n "${IP:-}" ] || { echo "EC2 lostfound-web-dev belum menyala."; exit 1; }
[ "${RDS:-}" = available ] || { echo "RDS belum siap (status: ${RDS:-tidak ada})."; exit 1; }
[ -n "$BUCKET" ] || { echo "Bucket foto belum ada."; exit 1; }

SSH=(ssh -i "$KUNCI" -o ConnectTimeout=10 -o StrictHostKeyChecking=accept-new -o HostKeyAlias="$ID" -o UserKnownHostsFile="$RAHASIA/known_hosts" "ec2-user@$IP")
"${SSH[@]}" true || { echo "SSH gagal. Kalau IP internetmu berubah: bash infra/perbarui-ip.sh"; exit 1; }
"${SSH[@]}" 'test -f /var/lib/lostfound-siap' || { echo "Instalasi EC2 belum selesai. Coba lagi 1-2 menit."; exit 1; }

[ -s "$D/../public/assets/app.css" ] || { echo "CSS belum di-build. Jalankan: npm run css"; exit 1; }
echo "1/3 Mengirim aplikasi"
tar -C "$D/.." -czf - app bin public sql composer.json composer.lock | "${SSH[@]}" 'sudo bash -euc "
  rm -rf /var/www/lostfound.baru; mkdir /var/www/lostfound.baru; cd /var/www/lostfound.baru
  tar -xzf - --no-same-owner
  COMPOSER_ALLOW_SUPERUSER=1 /usr/local/bin/composer install --no-dev --no-interaction --quiet
  chown -R root:root . ; chmod -R u=rwX,go=rX .
  rm -rf /var/www/lostfound.lama; mv /var/www/lostfound /var/www/lostfound.lama; mv /var/www/lostfound.baru /var/www/lostfound
  systemctl reload php-fpm"'

echo "2/3 Menulis konfigurasi di luar web root"
[ -s "$RAHASIA/db-app-password" ] || printf '%s' "$(openssl rand -hex 16)" >"$RAHASIA/db-app-password"
"${SSH[@]}" 'sudo bash -c "umask 027; cat >/etc/lostfound/config.php; chown root:apache /etc/lostfound/config.php; chmod 640 /etc/lostfound/config.php"' <<CFG
<?php
return [
    'db_host' => '$HOST', 'db_port' => 3306, 'db_nama' => 'lostfound',
    'db_user' => 'lostfound_app', 'db_password' => '$(<"$RAHASIA/db-app-password")',
    'db_ca' => '/etc/lostfound/rds-ca.pem',
    'bucket' => '$BUCKET', 'region' => 'us-east-1',
];
CFG

echo "3/3 Memasang skema database"
"${SSH[@]}" 'sudo php /var/www/lostfound/bin/pasang-db.php' <"$RAHASIA/db-master-password"
"${SSH[@]}" 'sudo rm -rf /var/www/lostfound.lama'
echo "Selesai: http://$IP/ -> HTTP $("${SSH[@]}" "curl -s -o /dev/null -w '%{http_code}' --max-time 15 http://localhost/") (diuji dari dalam EC2)"
