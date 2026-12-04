# Sandvine PTS Capacity Explorer
Enterprise subscriber IP mapping capacity monitoring and SNMP automation. Independent portfolio project, not affiliated with Sandvine.
 
[Launch synthetic demo](https://kbuckle10.github.io/sandvine-pts-capacity-explorer/)

## On-premises prerequisites
Linux, Apache/PHP 8.1+, Bash, awk, Net-SNMP. Use an authenticated HTTPS virtual host with REMOTE_USER populated by server authentication. Restrict egress to approved PTS management addresses on UDP 161. Run as an unprivileged account. Never expose the live API publicly.
Set PTS_CONFIG in the PHP service environment to an absolute path outside the web root. Example:
```json
{"devices":{"PTS-01":"192.0.2.10"},"snmp_config_dir":"/etc/pts/snmp"}
```
Replace documentation addresses locally. Configure defCommunity in a protected snmp.conf in that directory. Keep all credentials outside Git. The collector supports configurable SNMPv2c and SNMPv3; live validation is pending.
POST api/poll.php with Content-Type: application/json and X-PTS-Request: 1, body {"devices":["PTS-01"]}. Five concurrent workers, up to 50 approved IDs per request. Configure PHP and proxy timeouts for bulk requests. Failed polls are UNKNOWN.
OID instances end in .200 and .201 as observed in the original walk; verify vendor definitions and live snmpget support before deployment.
Utilization = 100 × (1 − available / total). High utilization indicates mapping capacity risk, not necessarily DHCP exhaustion.
## Status
Demo dashboard deployed; live backend committed but production UAT pending. No custom Actions workflows required.

## SNMP polling and data storage
The Sandvine Policy Traffic Switch (PTS) is polled using Net-SNMP snmpget (SNMP GET over UDP 161), with SNMPv2c or SNMPv3 configured locally. snmpwalk is used for initial OID discovery, not routine collection.
The observed Gauge32 instances are .1.3.6.1.4.1.11610.435.7742.1.3.200 (interpreted as total subscriber IP mapping capacity) and .1.3.6.1.4.1.11610.435.7742.1.3.201 (interpreted as available capacity). Confirm these interpretations against the vendor MIB and approved live device before production use.
Bash/awk computes utilization = 100 × (total − available) / total. PHP validates the approved inventory, invokes the collector and optionally persists results through PDO SQLite. Example: 3450 total, 40 available, 3410 mapped, 98.84% utilization (CRITICAL at the default 90% threshold). Below 75% is OK; 75% to below 90% is WARNING. Failed polls are UNKNOWN.
SQLite is an embedded file database, not a separate server. Set PTS_HISTORY_DB to a protected absolute path outside the web root, e.g. /var/lib/pts/capacity.sqlite. The readings table stores device, collected_at (UTC), total_ips, available_ips, mapping_percent and poll_status. The alarm_state table stores device and last notified status. Historical readings support trends and forecasting. GitHub Pages uses synthetic browser data only; it does not access SQLite or live SNMP.
