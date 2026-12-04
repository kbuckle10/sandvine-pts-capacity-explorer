# Acceptance checklist
All items require recorded evidence before production release.
- Demo: load Pages, verify single/bulk selection, thresholds at 75/90, donuts, CSV import/export, theme, mobile navigation, market analytics and synthetic forecast.
- Collector: run bash tests/test_collector.sh locally; verify both OIDs on approved PTS with vendor MIB. Compare results to existing monitoring script.
- PHP: lint each api/*.php; verify authentication, rejected unapproved devices, request size limits, 1/50 device batches, timeout and UNKNOWN results.
- Storage: install PDO SQLite, set PTS_HISTORY_DB outside web root in a protected writable directory; verify persistence and historical queries, backup and retention policy.
- Live UI: verify approved inventory, live results, failure counts, history and forecast prerequisites.
- Security: restrict network egress, protect credentials, disable public live access, enforce HTTPS and server authentication; review service account permissions and concurrency under multiple requests.
- Remaining scope: scheduled collection, SNMPv3, notifications, production inventory administration, unified live charts.
No custom GitHub Actions workflow is needed. Tests are intended for local execution. No production acceptance is claimed.
