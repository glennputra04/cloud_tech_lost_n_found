#!/usr/bin/env bash
# Tahap 3: bucket S3 privat, DB subnet group, RDS MySQL Single-AZ.
# Aman diulang: resource yang sudah ada tidak dibuat lagi.
# RDS baru siap beberapa menit setelah skrip selesai. Cek: bash infra/03-cek-storage.sh
set -euo pipefail
source "$(dirname "$0")/_umum.sh"
pastikan_akun

VERSI=8.4.13
RAHASIA="${RAHASIA_DIR:-$HOME/.lostfound}"      # di luar proyek, OneDrive, dan Git
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
PIDS=()
bg() { local f=$1; shift; "$@" >"$T/$f" & PIDS+=($!); }
tunggu() { local p; for p in "${PIDS[@]}"; do wait "$p"; done; PIDS=(); }

# --- S3: privat, semua akses publik diblokir, terenkripsi ---
buat_s3() {
  local b; b=$(q s3api list-buckets --query "Buckets[?starts_with(Name,'lostfound-foto-')].Name | [0]")
  if [ -z "$b" ]; then
    b="lostfound-foto-$(openssl rand -hex 4)"
    q s3api create-bucket --bucket "$b" >/dev/null
  fi
  q s3api put-public-access-block --bucket "$b" --public-access-block-configuration BlockPublicAcls=true,IgnorePublicAcls=true,BlockPublicPolicy=true,RestrictPublicBuckets=true
  q s3api put-bucket-tagging --bucket "$b" --tagging 'TagSet=[{Key=Project,Value=lostfound}]'
  echo "$b"
}

# --- RDS ---
buat_rds() {
  local ada vpc sg subnet pwfile
  ada=$(q rds describe-db-instances --query "DBInstances[?DBInstanceIdentifier=='lostfound-db'].DBInstanceStatus | [0]")
  [ -z "$ada" ] || { echo "sudah ada ($ada)"; return; }

  vpc=$(q ec2 describe-vpcs --filters Name=tag:Name,Values=lostfound-vpc --query 'Vpcs[0].VpcId')
  [ -n "$vpc" ] || { echo "lostfound-vpc belum ada" >&2; return 1; }
  sg=$(q ec2 describe-security-groups --filters Name=vpc-id,Values="$vpc" Name=group-name,Values=lf-db-sg --query 'SecurityGroups[0].GroupId')
  subnet=$(q ec2 describe-subnets --filters Name=vpc-id,Values="$vpc" 'Name=tag:Name,Values=lostfound-db-*' --query 'Subnets[].SubnetId')
  [ -n "$sg" ] && [ "$(wc -w <<<"$subnet")" -eq 2 ] || { echo "lf-db-sg atau 2 subnet DB tidak ditemukan" >&2; return 1; }

  ada=$(q rds describe-db-subnet-groups --query "DBSubnetGroups[?DBSubnetGroupName=='lostfound-db-subnets'].DBSubnetGroupName | [0]")
  # $subnet sengaja tanpa kutip: dua ID menjadi dua argumen
  [ -n "$ada" ] || q rds create-db-subnet-group --db-subnet-group-name lostfound-db-subnets \
    --db-subnet-group-description "Subnet DB lostfound di 2 AZ" --subnet-ids $subnet --query DBSubnetGroup.DBSubnetGroupName >/dev/null

  # Password acak dibuat sekali, tidak pernah ditampilkan, dan dibaca AWS CLI langsung dari file
  mkdir -p "$RAHASIA"; pwfile="$RAHASIA/db-master-password"
  [ -s "$pwfile" ] || printf '%s' "$(openssl rand -hex 16)" >"$pwfile"

  q rds create-db-instance --db-instance-identifier lostfound-db --db-name lostfound \
    --engine mysql --engine-version "$VERSI" --db-instance-class db.t3.micro \
    --storage-type gp2 --allocated-storage 20 --storage-encrypted \
    --master-username lfadmin --master-user-password "file://$(cygpath -m "$pwfile" 2>/dev/null || echo "$pwfile")" \
    --db-subnet-group-name lostfound-db-subnets --vpc-security-group-ids "$sg" \
    --availability-zone us-east-1a --no-multi-az --no-publicly-accessible \
    --backup-retention-period 1 --monitoring-interval 0 --no-enable-performance-insights \
    --no-deletion-protection --copy-tags-to-snapshot --tags Key=Project,Value=lostfound \
    --query DBInstance.DBInstanceStatus
}

bg s3 buat_s3
bg rds buat_rds
tunggu
echo "S3   $(<"$T/s3")"
echo "RDS  $(<"$T/rds")"
