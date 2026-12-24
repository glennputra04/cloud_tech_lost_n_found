#!/usr/bin/env bash
# Tahap 2: VPC, 4 subnet, Internet Gateway, 2 route table, 3 security group.
# Aman diulang: resource yang sudah ada (dilihat dari nama) tidak dibuat lagi.
# Pakai: bash infra/02-buat-jaringan.sh [IP-LAPTOP]
set -euo pipefail
source "$(dirname "$0")/_umum.sh"
pastikan_akun

IPKU="${1:-$(curl -s --max-time 10 https://checkip.amazonaws.com)}"
[[ "$IPKU" =~ ^([0-9]{1,3}\.){3}[0-9]{1,3}$ ]] || { echo "IP laptop tidak terbaca: '$IPKU'"; exit 1; }

# Langkah yang tidak saling bergantung dijalankan bersamaan (satu panggilan CLI ~5 detik).
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
PIDS=()
bg() { local f=$1; shift; "$@" >"$T/$f" & PIDS+=($!); }
tunggu() { local p; for p in "${PIDS[@]}"; do wait "$p"; done; PIDS=(); }

tag() { echo "ResourceType=$1,Tags=[{Key=Name,Value=$2},{Key=Project,Value=lostfound}]"; }

# --- VPC ---
VPC=$(q ec2 describe-vpcs --filters Name=tag:Name,Values=lostfound-vpc --query 'Vpcs[].VpcId')
[ "$(wc -w <<<"$VPC")" -le 1 ] || { echo "Ada lebih dari satu lostfound-vpc: $VPC"; exit 1; }
if [ -z "$VPC" ]; then
  VPC=$(q ec2 create-vpc --cidr-block 10.0.0.0/16 --tag-specifications "$(tag vpc lostfound-vpc)" --query Vpc.VpcId)
  "$AWS_BIN" ec2 wait vpc-available --vpc-ids "$VPC"
fi
q ec2 modify-vpc-attribute --vpc-id "$VPC" --enable-dns-support Value=true  # harus aktif sebelum hostnames
q ec2 modify-vpc-attribute --vpc-id "$VPC" --enable-dns-hostnames Value=true
echo "VPC      $VPC"

# --- Subnet ---
subnet() { # nama cidr az
  local id; id=$(q ec2 describe-subnets --filters Name=vpc-id,Values="$VPC" Name=cidr-block,Values="$2" --query 'Subnets[0].SubnetId')
  [ -n "$id" ] || id=$(q ec2 create-subnet --vpc-id "$VPC" --cidr-block "$2" --availability-zone "$3" --tag-specifications "$(tag subnet "$1")" --query Subnet.SubnetId)
  echo "$id"
}
bg pa subnet lostfound-public-a 10.0.1.0/24 us-east-1a
bg pb subnet lostfound-public-b 10.0.2.0/24 us-east-1b
bg da subnet lostfound-db-a 10.0.11.0/24 us-east-1a
bg db subnet lostfound-db-b 10.0.12.0/24 us-east-1b
tunggu
PUB_A=$(<"$T/pa") PUB_B=$(<"$T/pb") DB_A=$(<"$T/da") DB_B=$(<"$T/db")
bg m1 q ec2 modify-subnet-attribute --subnet-id "$PUB_A" --map-public-ip-on-launch
bg m2 q ec2 modify-subnet-attribute --subnet-id "$PUB_B" --map-public-ip-on-launch
tunggu
echo "Subnet   publik: $PUB_A $PUB_B | db: $DB_A $DB_B"

# --- Internet Gateway ---
IGW=$(q ec2 describe-internet-gateways --filters Name=tag:Name,Values=lostfound-igw --query 'InternetGateways[0].InternetGatewayId')
[ -n "$IGW" ] || IGW=$(q ec2 create-internet-gateway --tag-specifications "$(tag internet-gateway lostfound-igw)" --query InternetGateway.InternetGatewayId)
TERPASANG=$(q ec2 describe-internet-gateways --internet-gateway-ids "$IGW" --query 'InternetGateways[0].Attachments[0].VpcId')
[ -n "$TERPASANG" ] || q ec2 attach-internet-gateway --internet-gateway-id "$IGW" --vpc-id "$VPC"
echo "IGW      $IGW"

# --- Route table: publik punya jalur ke internet, DB hanya jalur lokal ---
rtb() { # nama subnet...
  local nama=$1 id s ada; shift
  id=$(q ec2 describe-route-tables --filters Name=vpc-id,Values="$VPC" Name=tag:Name,Values="$nama" --query 'RouteTables[0].RouteTableId')
  [ -n "$id" ] || id=$(q ec2 create-route-table --vpc-id "$VPC" --tag-specifications "$(tag route-table "$nama")" --query RouteTable.RouteTableId)
  for s in "$@"; do
    ada=$(q ec2 describe-route-tables --filters Name=association.subnet-id,Values="$s" --query 'RouteTables[0].RouteTableId')
    [ -n "$ada" ] || q ec2 associate-route-table --route-table-id "$id" --subnet-id "$s" --query AssociationId >/dev/null
  done
  echo "$id"
}
bg rp rtb lostfound-public-rt "$PUB_A" "$PUB_B"
bg rd rtb lostfound-db-rt "$DB_A" "$DB_B"
tunggu
RT_PUB=$(<"$T/rp") RT_DB=$(<"$T/rd")
ADA=$(q ec2 describe-route-tables --route-table-ids "$RT_PUB" --query "RouteTables[0].Routes[?DestinationCidrBlock=='0.0.0.0/0'] | [0].GatewayId")
[ -n "$ADA" ] || q ec2 create-route --route-table-id "$RT_PUB" --destination-cidr-block 0.0.0.0/0 --gateway-id "$IGW" >/dev/null
echo "Route    publik: $RT_PUB | db: $RT_DB"

# --- Security group ---
sg() { # nama deskripsi
  local id; id=$(q ec2 describe-security-groups --filters Name=vpc-id,Values="$VPC" Name=group-name,Values="$1" --query 'SecurityGroups[0].GroupId')
  [ -n "$id" ] || id=$(q ec2 create-security-group --vpc-id "$VPC" --group-name "$1" --description "$2" --tag-specifications "$(tag security-group "$1")" --query GroupId)
  echo "$id"
}
izinkan() { # sg port sumber(JMESPath cek) ip-permission
  local ada; ada=$(q ec2 describe-security-group-rules --filters Name=group-id,Values="$1" --query "SecurityGroupRules[?!IsEgress && FromPort==\`$2\` && $3] | [0].SecurityGroupRuleId")
  [ -n "$ada" ] || q ec2 authorize-security-group-ingress --group-id "$1" --ip-permissions "$4" --query 'SecurityGroupRules[0].SecurityGroupRuleId' >/dev/null
}
dari_ip() { izinkan "$1" "$2" "CidrIpv4=='$3'" "IpProtocol=tcp,FromPort=$2,ToPort=$2,IpRanges=[{CidrIp=$3,Description=$4}]"; }
dari_sg() { izinkan "$1" "$2" "ReferencedGroupInfo.GroupId=='$3'" "IpProtocol=tcp,FromPort=$2,ToPort=$2,UserIdGroupPairs=[{GroupId=$3,Description=$4}]"; }

bg sa sg lf-alb-sg "ALB: HTTP dari publik"
bg sw sg lf-web-sg "Web: HTTP dari ALB dan SSH dari IP mahasiswa"
bg sd sg lf-db-sg "RDS: MySQL dari web server"
tunggu
SG_ALB=$(<"$T/sa") SG_WEB=$(<"$T/sw") SG_DB=$(<"$T/sd")
bg i1 dari_ip "$SG_ALB" 80 0.0.0.0/0 http-publik
bg i2 dari_sg "$SG_WEB" 80 "$SG_ALB" http-dari-alb
bg i3 dari_ip "$SG_WEB" 22 "$IPKU/32" ssh-mahasiswa
bg i4 dari_ip "$SG_WEB" 80 "$IPKU/32" sementara-hapus-di-tahap-7
bg i5 dari_sg "$SG_DB" 3306 "$SG_WEB" mysql-dari-web
tunggu
echo "SG       alb: $SG_ALB | web: $SG_WEB | db: $SG_DB"
echo "Selesai. Lanjut: bash infra/02-cek-jaringan.sh"
