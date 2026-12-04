#!/usr/bin/env bash
set -euo pipefail
root=$(cd "$(dirname "$0")/.." && pwd)
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
cat > "$tmp/snmpget" <<'EOF'
#!/bin/bash
printf '%s\n' "$MOCK_TOTAL" "$MOCK_FREE"
EOF
chmod +x "$tmp/snmpget"
export PATH="$tmp:$PATH" SNMPCONFPATH="$tmp"
export MOCK_TOTAL=3450 MOCK_FREE=40
result=$(bash "$root/scripts/snmp_mapping.sh" PTS-DEMO-01)
[[ "$result" == *'"mapping_percent":98.84'* ]]
export MOCK_FREE=3450
[[ $(bash "$root/scripts/snmp_mapping.sh" PTS-DEMO-01) == *'"mapping_percent":0.00'* ]]
export MOCK_FREE=0
[[ $(bash "$root/scripts/snmp_mapping.sh" PTS-DEMO-01) == *'"mapping_percent":100.00'* ]]
export MOCK_TOTAL=0
if bash "$root/scripts/snmp_mapping.sh" PTS-DEMO-01; then exit 1; fi
export MOCK_TOTAL=10 MOCK_FREE=11
if bash "$root/scripts/snmp_mapping.sh" PTS-DEMO-01; then exit 1; fi
if bash "$root/scripts/snmp_mapping.sh" 'bad;command'; then exit 1; fi
echo 'Collector regression tests passed'
