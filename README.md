# Sandvine PTS Capacity Explorer
Enterprise subscriber IP mapping capacity monitoring and SNMP automation. Independent portfolio project, not affiliated with Sandvine.
 
[Launch synthetic demo](https://kbuckle10.github.io/sandvine-pts-capacity-explorer/)

## On-premises prerequisites
Linux, Apache/PHP 8.1+, Bash, awk, Net-SNMP. Use an authenticated HTTPS virtual host with REMOTE_USER populated by server authentication. Restrict egress to approved PTS management addresses on UDP 161. Run as an unprivileged account. Never expose the live API publicly.
Set PTS_CONFIG in the PHP service environment to an absolute path outside the web root. Example:
```json
{"devices":{"PTS-01":"192.0.2.10"},"snmp_config_dir":"/etc/pts/snmp"}
```
Replace documentation addresses locally. Configure defCommunity in a protected snmp.conf in that directory. Keep all credentials outside Git. The current collector supports SNMPv2c; v3 is pending.
POST api/poll.php with Content-Type: application/json and X-PTS-Request: 1, body {"devices":["PTS-01"]}. Five concurrent workers, up to 50 approved IDs per request. Configure PHP and proxy timeouts for bulk requests. Failed polls are UNKNOWN.
OID instances end in .200 and .201 as observed in the original walk; verify vendor definitions and live snmpget support before deployment.
Utilization = 100 × (1 − available / total). High utilization indicates mapping capacity risk, not necessarily DHCP exhaustion.
## Status
Demo dashboard deployed; live backend committed but production UAT pending. No custom Actions workflows required.
