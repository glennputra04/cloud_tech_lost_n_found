#!/bin/bash
# User data: dijalankan sekali sebagai root saat EC2 pertama kali menyala.
# Log: /var/log/cloud-init-output.log
set -euxo pipefail
dnf install -y httpd php8.4 php8.4-cli php8.4-fpm php8.4-mysqlnd php8.4-mbstring php8.4-xml php8.4-opcache php8.4-gd unzip

cat >/etc/php.d/90-lostfound.ini <<'INI'
upload_max_filesize = 5M
post_max_size = 6M
expose_php = Off
display_errors = Off
log_errors = On
date.timezone = Asia/Jakarta
INI

cat >/etc/httpd/conf.d/lostfound.conf <<'CONF'
ServerTokens Prod
ServerSignature Off
TraceEnable Off
<VirtualHost *:80>
    DocumentRoot /var/www/lostfound/public
    <Directory /var/www/lostfound/public>
        Options None
        AllowOverride None
        Require all granted
        DirectoryIndex index.php
    </Directory>
</VirtualHost>
CONF
mkdir -p /var/www/lostfound/public
echo 'Server siap, aplikasi belum di-deploy.' >/var/www/lostfound/public/index.html

# Sertifikat RDS supaya koneksi database terenkripsi dan terverifikasi
install -d -m 750 -g apache /etc/lostfound
curl -fsS -o /etc/lostfound/rds-ca.pem https://truststore.pki.rds.amazonaws.com/global/global-bundle.pem

# Composer, dengan pemeriksaan checksum resmi
cd /tmp
curl -fsS -o composer-setup.php https://getcomposer.org/installer
echo "$(curl -fsS https://composer.github.io/installer.sig)  composer-setup.php" | sha384sum -c -
HOME=/root php composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm composer-setup.php

systemctl enable --now php-fpm httpd
touch /var/lib/lostfound-siap
