#!/usr/bin/env bash
# Tinjauan keamanan (bukti T09). Hanya membaca. Pemeriksaan dijalankan bersamaan.
set -uo pipefail
D="$(cd "$(dirname "$0")" && pwd)"
source "$D/_umum.sh"
pastikan_akun
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
cek() { [ "$2" = "$3" ] && echo "OK     $1" || echo "PERIKSA $1 (sekarang: ${2:-kosong}, seharusnya: $3)"; }
sg_masuk() { q ec2 describe-security-groups --filters Name=group-name,Values="$1" --query 'SecurityGroups[0].GroupId'; }

{ read -r pub multi enk mon <<<"$(q rds describe-db-instances --query "DBInstances[?DBInstanceIdentifier=='lostfound-db'] | [0].[PubliclyAccessible,MultiAZ,StorageEncrypted,DBInstanceStatus]")"
  cek "RDS Public access: No" "$pub" False; cek "RDS terenkripsi" "$enk" True; cek "RDS Single-AZ (bukan HA)" "$multi" False; } >"$T/1" &
{ b=$(q s3api list-buckets --query "Buckets[?starts_with(Name,'lostfound-foto-')].Name | [0]")
  cek "S3 Block Public Access: On" "$(q s3api get-public-access-block --bucket "$b" --query 'PublicAccessBlockConfiguration.[BlockPublicAcls,IgnorePublicAcls,BlockPublicPolicy,RestrictPublicBuckets]' | tr '\t' ' ')" "True True True True"
  cek "S3 terenkripsi" "$(q s3api get-bucket-encryption --bucket "$b" --query 'ServerSideEncryptionConfiguration.Rules[0].ApplyServerSideEncryptionByDefault.SSEAlgorithm')" AES256; } >"$T/2" &
{ a=$(sg_masuk lf-alb-sg); w=$(sg_masuk lf-web-sg); d=$(sg_masuk lf-db-sg)
  q ec2 describe-security-group-rules --filters "Name=group-id,Values=$a,$w,$d" --query 'SecurityGroupRules[?!IsEgress].[GroupId,IpProtocol,FromPort,ToPort,CidrIpv4,CidrIpv6,ReferencedGroupInfo.GroupId,Description]' >"$T/aturan"
  while IFS=$'\t' read -r g proto dari ke ip ip6 ref ket || [ -n "$g" ]; do
    case "$g|$proto|$dari-$ke|$ip|$ip6|$ref" in
      "$a|tcp|80-80|0.0.0.0/0|None|None") echo "OK     lf-alb-sg: 80 dari publik" ;;
      "$w|tcp|80-80|None|None|$a")        echo "OK     lf-web-sg: 80 dari lf-alb-sg" ;;
      "$w|tcp|22-22|"*"/32|None|None")    echo "OK     lf-web-sg: 22 dari satu IP mahasiswa" ;;
      "$w|tcp|80-80|"*"/32|None|None")    echo "SEMENTARA lf-web-sg: 80 dari satu IP mahasiswa, dihapus setelah ALB jalan" ;;
      "$d|tcp|3306-3306|None|None|$w")    echo "OK     lf-db-sg: 3306 dari lf-web-sg" ;;
      *) echo "PERIKSA aturan tidak dikenal: $g $proto $dari-$ke $ip $ip6 $ref $ket" ;;
    esac
  done <"$T/aturan" >"$T/sg"
  cat "$T/sg"
  for wajib in 'lf-alb-sg: 80 dari publik' 'lf-web-sg: 80 dari lf-alb-sg' 'lf-db-sg: 3306 dari lf-web-sg'; do
    grep -qF "OK     $wajib" "$T/sg" || echo "PERIKSA aturan wajib tidak ditemukan: $wajib"
  done; } >"$T/3" &
{ q ec2 describe-instances --filters Name=tag:Project,Values=lostfound Name=instance-state-name,Values=running,stopped --query 'Reservations[].Instances[].[InstanceId,MetadataOptions.HttpTokens,IamInstanceProfile.Arn]' >"$T/ec2"
  [ -s "$T/ec2" ] || echo "PERIKSA tidak ada EC2 proyek yang bisa diperiksa"
  while read -r id imds arn || [ -n "$id" ]; do
    cek "$id memakai LabInstanceProfile" "${arn##*/}" LabInstanceProfile; cek "$id wajib IMDSv2" "$imds" required; done <"$T/ec2"; } >"$T/4" &
{ cd "$D/.."
  # Pola access key AWS, private key, dan isi file rahasia lokal. Yang dicetak hanya nama file.
  pola='(AKIA|ASIA)[A-Z0-9]{16}|BEGIN [A-Z ]*PRIVATE KEY|aws_secret_access_key *='
  temu=$(git ls-files -co --exclude-standard -z | xargs -0 grep -lIE "$pola" 2>/dev/null | grep -v '07-cek-keamanan.sh')
  for f in "$HOME/.lostfound/db-master-password" "$HOME/.lostfound/db-app-password"; do
    [ ! -s "$f" ] || temu+=$(git ls-files -co --exclude-standard -z | xargs -0 grep -lIFf "$f" 2>/dev/null)
  done
  cek "Tidak ada rahasia di source" "${temu:-tidak ada}" "tidak ada"; } >"$T/5" &
wait; cat "$T"/[1-5]
grep -q '^PERIKSA' "$T"/[1-5] && exit 1 || exit 0
