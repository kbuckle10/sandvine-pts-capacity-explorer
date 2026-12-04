# Operations
Use a dedicated unprivileged Linux service account and authenticated loopback HTTPS endpoint. Install PHP CLI, PDO SQLite, curl, Bash and Net-SNMP. Configure the web service and CLI environment separately.
Required CLI variables: PTS_CONFIG, PTS_HISTORY_DB, PTS_LOCAL_POLL_URL (https://localhost/.../api/poll.php), PTS_CURL_NETRC (protected netrc file for a dedicated authorized account). Use a trusted TLS certificate; never disable verification. Store environment files, database, lock file and credentials outside web root with restrictive permissions. Use an approved inventory only.
Example cron (five minutes, optional): */5 * * * * /usr/local/sbin/pts-collect-wrapper
The administrator must create the wrapper to load the protected environment and exec php /opt/pts/scripts/collect.php. Redirect output to a protected rotated log. Confirm the interval exceeds typical collection duration; the CLI lock skips overlapping runs.
SNMPv3: set snmp_version to "3" in local JSON configuration and use protected Net-SNMP snmp.conf with defSecurityName, defSecurityLevel authPriv, defAuthType, defPrivType and corresponding passphrases. Select algorithms supported by the device. Default remains 2c. Never commit secrets. Verify SNMPv3 on an approved device before rollout.
No scheduler is enabled by this repository. Local UAT is mandatory.

## Alarm notifications
Configure PTS_ALARM_EMAIL, PTS_HISTORY_DB, PTS_WARNING (default 75) and PTS_CRITICAL (default 90). Run php scripts/notify.php after collection, using the protected service environment. PHP mail requires a configured local mail transport. Successful submission is not proof of delivery. State changes trigger notifications, unchanged states are suppressed, and failed submissions are retried on the next invocation. Readings older than 30 minutes are UNKNOWN. Keep CLI and UI thresholds aligned. Test delivery and recovery before enabling cron. No email has been sent by development.

## Standalone monitoring CLI

Set `SNMPCONFPATH` to the protected Net-SNMP configuration directory. Run `bash scripts/snmp_mapping.sh -I 192.0.2.10 -W 70 -T 85` (example address). Optional `-V 2c` or `-V 3`, `-F text` or `-F json`. Monitoring exit codes: 0 OK, 1 WARNING, 2 CRITICAL, 3 UNKNOWN. Positional host mode remains JSON collection-only for PHP. Community credentials remain in protected configuration. Production inventory threshold overrides use `thresholds` keyed by device ID with numeric `warning` and `critical` fields. Defaults 75 and 90; warning must be lower than critical. Verify all live components before enabling notifications.
