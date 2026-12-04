#!/usr/bin/env bash
set -euo pipefail
# Credentials are supplied through a protected Net-SNMP configuration.
host=${1:-}
[[ "$host" =~ ^[a-zA-Z0-9][a-zA-Z0-9.-]*$ ]] || exit 2
[[ -n "${SNMPCONFPATH:-}" ]] || { echo 'Protected SNMP configuration required' >&2; exit 2; }
base=.1.3.6.1.4.1.11610.435.7742.1.3
version=${SNMP_VERSION:-2c}
[[ "$version" == 2c || "$version" == 3 ]] || exit 2
values=$(snmpget -v"$version" -t 2 -r 1 -Oqv "$host" "$base.200" "$base.201")
mapfile -t lines <<< "$values"
[[ ${#lines[@]} == 2 && "${lines[0]}" =~ ^[0-9]+$ && "${lines[1]}" =~ ^[0-9]+$ ]] || exit 3
awk -v total="${lines[0]}" -v free="${lines[1]}" 'BEGIN { if(total<=0 || free<0 || free>total || total>4294967295) exit 3; printf "{\"total_ips\":%.0f,\"available_ips\":%.0f,\"mapped_ips\":%.0f,\"mapping_percent\":%.2f}\n",total,free,total-free,100*(1-free/total) }'
