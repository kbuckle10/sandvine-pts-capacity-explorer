#!/usr/bin/env bash
set -euo pipefail
# Credentials are supplied through a protected Net-SNMP configuration.
host=${1:-}
warning=75
critical=90
format=json
monitor=0
if [[ "$host" == -* ]]; then
 monitor=1; host=; format=text
 while getopts ":I:W:T:V:F:" opt; do
  case "$opt" in
   I) host=$OPTARG;;
   W) warning=$OPTARG;;
   T) critical=$OPTARG;;
   V) SNMP_VERSION=$OPTARG;;
   F) format=$OPTARG;;
   *) echo "Invalid or missing option" >&2; exit 3;;
  esac
 done
 shift $((OPTIND-1))
 [[ $# == 0 ]] || exit 3
fi
if ((monitor)); then
 trap 'exit 3' ERR
 [[ "$format" == text || "$format" == json ]] || exit 3
 [[ "$warning" =~ ^[0-9]+([.][0-9]+)?$ && "$critical" =~ ^[0-9]+([.][0-9]+)?$ ]] || exit 3
 awk -v w="$warning" -v c="$critical" 'BEGIN{exit !(w>=0 && c<=100 && w<c)}' || exit 3
fi
[[ "$host" =~ ^[a-zA-Z0-9][a-zA-Z0-9.-]*$ ]] || exit $((monitor?3:2))
[[ -n "${SNMPCONFPATH:-}" ]] || { echo 'Protected SNMP configuration required' >&2; exit $((monitor?3:2)); }
base=.1.3.6.1.4.1.11610.435.7742.1.3
version=${SNMP_VERSION:-2c}
[[ "$version" == 2c || "$version" == 3 ]] || exit $((monitor?3:2))
values=$(snmpget -v"$version" -t 2 -r 1 -Oqv "$host" "$base.200" "$base.201")
mapfile -t lines <<< "$values"
[[ ${#lines[@]} == 2 && "${lines[0]}" =~ ^[0-9]+$ && "${lines[1]}" =~ ^[0-9]+$ ]] || exit 3
if ((monitor)); then
 awk -v total="${lines[0]}" -v free="${lines[1]}" -v w="$warning" -v c="$critical" -v fmt="$format" 'BEGIN {
 if(total<=0 || free<0 || free>total || total>4294967295) exit 3;
 p=100*(1-free/total); code=p>=c?2:p>=w?1:0; status=code==2?"CRITICAL":code==1?"WARNING":"OK";
 if(fmt=="json") printf "{\"total_ips\":%.0f,\"available_ips\":%.0f,\"mapped_ips\":%.0f,\"mapping_percent\":%.2f,\"warning_threshold\":%g,\"critical_threshold\":%g,\"status\":\"%s\"}\n",total,free,total-free,p,w,c,status;
 else printf "%s: Mapping %.2f%% (warning %g%%, critical %g%%); total %.0f, available %.0f, mapped %.0f\n",status,p,w,c,total,free,total-free;
 exit code
 }' && exit 0 || { code=$?; exit "$code"; }
fi
awk -v total="${lines[0]}" -v free="${lines[1]}" 'BEGIN { if(total<=0 || free<0 || free>total || total>4294967295) exit 3; printf "{\"total_ips\":%.0f,\"available_ips\":%.0f,\"mapped_ips\":%.0f,\"mapping_percent\":%.2f}\n",total,free,total-free,100*(1-free/total) }'
