# Technical architecture

## SNMP polling and data storage
The Sandvine Policy Traffic Switch (PTS) is polled using Net-SNMP snmpget (SNMP GET over UDP 161), with SNMPv2c or SNMPv3 configured locally. snmpwalk is used for initial OID discovery, not routine collection.
The observed Gauge32 instances are .1.3.6.1.4.1.11610.435.7742.1.3.200 (interpreted as total subscriber IP mapping capacity) and .1.3.6.1.4.1.11610.435.7742.1.3.201 (interpreted as available capacity). Confirm these interpretations against the vendor MIB and approved live device before production use.
Bash/awk computes utilization = 100 × (total − available) / total. PHP validates the approved inventory, invokes the collector and optionally persists results through PDO SQLite. Example: 3450 total, 40 available, 3410 mapped, 98.84% utilization (CRITICAL at the default 90% threshold). Below 75% is OK; 75% to below 90% is WARNING. Failed polls are UNKNOWN.
SQLite is an embedded file database, not a separate server. Set PTS_HISTORY_DB to a protected absolute path outside the web root, e.g. /var/lib/pts/capacity.sqlite. The readings table stores device, collected_at (UTC), total_ips, available_ips, mapping_percent and poll_status. The alarm_state table stores device and last notified status. Historical readings support trends and forecasting. GitHub Pages uses synthetic browser data only; it does not access SQLite or live SNMP.

Data flow: PTS → SNMP GET response → Bash/awk → PHP → SQLite → history API → dashboard. Scheduled notification processing reads SQLite separately.
