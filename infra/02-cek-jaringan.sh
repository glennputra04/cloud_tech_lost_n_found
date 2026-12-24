#!/usr/bin/env bash
# Hanya membaca, tidak mengubah apa pun. Pemeriksaan dijalankan bersamaan.
set -uo pipefail
source "$(dirname "$0")/_umum.sh"
pastikan_akun
VPC=$(q ec2 describe-vpcs --filters Name=tag:Name,Values=lostfound-vpc --query 'Vpcs[0].VpcId')
[ -n "$VPC" ] || { echo "lostfound-vpc belum ada."; exit 1; }
T=$(mktemp -d); trap 'rm -rf "$T"' EXIT
F="Name=vpc-id,Values=$VPC"
lihat() { local f=$1 j=$2; shift 2; { echo "== $j"; "$AWS_BIN" "$@" --output table 2>&1; echo; } >"$T/$f"; }
lihat 1 "VPC" ec2 describe-vpcs --vpc-ids "$VPC" --query 'Vpcs[].{Id:VpcId,CIDR:CidrBlock,Status:State}' &
lihat 2 "Subnet" ec2 describe-subnets --filters "$F" --query 'sort_by(Subnets,&CidrBlock)[].{Nama:Tags[?Key==`Name`]|[0].Value,CIDR:CidrBlock,AZ:AvailabilityZone,IPPublikOtomatis:MapPublicIpOnLaunch}' &
lihat 3 "Route (hanya public-rt yang boleh punya igw)" ec2 describe-route-tables --filters "$F" --query 'RouteTables[].{Nama:Tags[?Key==`Name`]|[0].Value,Gateway:join(`, `,Routes[].GatewayId),JumlahSubnet:length(Associations[?SubnetId])}' &
lihat 4 "Aturan masuk security group" ec2 describe-security-group-rules --filters "Name=group-id,Values=$(q ec2 describe-security-groups --filters "$F" "Name=group-name,Values=lf-*" --query 'join(`,`,SecurityGroups[].GroupId)')" --query 'SecurityGroupRules[?!IsEgress].{SG:GroupId,Port:FromPort,DariIP:CidrIpv4,DariSG:ReferencedGroupInfo.GroupId,Ket:Description}' &
lihat 5 "NAT Gateway (harus kosong)" ec2 describe-nat-gateways --filter "$F" --query 'NatGateways[].{Id:NatGatewayId,Status:State}' &
lihat 6 "Elastic IP (harus kosong)" ec2 describe-addresses --query 'Addresses[].{IP:PublicIp}' &
wait
cat "$T"/*
