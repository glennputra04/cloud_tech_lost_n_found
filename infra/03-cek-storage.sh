#!/usr/bin/env bash
# Cek S3 dan RDS. Satu-satunya perubahan: objek uji kecil di S3, dihapus lagi di akhir.
set -uo pipefail
source "$(dirname "$0")/_umum.sh"
pastikan_akun
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT

cek_s3() {
  local b k=uji/cek.txt url; b=$(q s3api list-buckets --query "Buckets[?starts_with(Name,'lostfound-foto-')].Name | [0]")
  [ -n "$b" ] || { echo "Bucket belum ada"; return; }
  echo "Bucket                      : $b"
  { echo "Blokir akses publik (4 True): $(q s3api get-public-access-block --bucket "$b" --query 'PublicAccessBlockConfiguration.[BlockPublicAcls,IgnorePublicAcls,BlockPublicPolicy,RestrictPublicBuckets]' | tr '\t' ' ')"; } >"$T/a" &
  { echo "Enkripsi                    : $(q s3api get-bucket-encryption --bucket "$b" --query 'ServerSideEncryptionConfiguration.Rules[0].ApplyServerSideEncryptionByDefault.SSEAlgorithm')"; } >"$T/b" &
  { echo "uji privat" | "$AWS_BIN" s3 cp - "s3://$b/$k" --only-show-errors && url=$(q s3 presign "s3://$b/$k" --expires-in 60)
    echo "Buka langsung (harus 403)   : $(curl -s -o /dev/null -w '%{http_code}' --max-time 15 "https://$b.s3.us-east-1.amazonaws.com/$k")"
    echo "Presigned URL (harus 200)   : $(curl -s -o /dev/null -w '%{http_code}' --max-time 15 "$url")"
    "$AWS_BIN" s3 rm "s3://$b/$k" --only-show-errors; } >"$T/c" 2>&1 &
  wait; cat "$T/a" "$T/b" "$T/c"
}
cek_rds() {
  "$AWS_BIN" rds describe-db-instances --query "DBInstances[?DBInstanceIdentifier=='lostfound-db'].{Status:DBInstanceStatus,Versi:EngineVersion,Kelas:DBInstanceClass,Storage:StorageType,GB:AllocatedStorage,AZ:AvailabilityZone,MultiAZ:MultiAZ,Publik:PubliclyAccessible,Enkripsi:StorageEncrypted,SG:VpcSecurityGroups[0].VpcSecurityGroupId,SubnetGroup:DBSubnetGroup.DBSubnetGroupName,Monitoring:MonitoringInterval,Endpoint:Endpoint.Address}" --output yaml
}
cek_s3 >"$T/s3" 2>&1 & cek_rds >"$T/rds" 2>&1 & wait
echo "== S3"; cat "$T/s3"; echo "== RDS"; cat "$T/rds"
