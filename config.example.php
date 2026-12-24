<?php
// Contoh saja. File asli ada di /etc/lostfound/config.php pada EC2, dibuat oleh infra/04-deploy.sh.
return [
    'db_host'     => 'ENDPOINT-RDS',
    'db_port'     => 3306,
    'db_nama'     => 'lostfound',
    'db_user'     => 'lostfound_app',
    'db_password' => 'ISI-DI-SERVER',
    'db_ca'       => '/etc/lostfound/rds-ca.pem',
    'bucket'      => 'NAMA-BUCKET',
    'region'      => 'us-east-1',
];
