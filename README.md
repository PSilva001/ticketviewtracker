# Ticket View Tracker for GLPI

A lightweight, security-focused GLPI plugin that tracks **who opened a ticket, how many times, when, and from which IP address** — directly inside a dedicated **Views** tab on each ticket.

Built and tested for **GLPI 11.0.x** (PHP 8.2+).

## Features (v1.1.1)

- **Dedicated Views Tab:** Adds a **Views** tab on each ticket displaying user full name, login, view count, first seen, last seen, and client IP address.
- **Granular Profile Permissions:** Tab visibility is controlled by a dedicated profile right (`Ticket View Tracker`) alongside GLPI entity access checks.
- **Configurable Debounce Window:** Prevents view-count inflation on repeated page refreshes (configurable in **Setup > General > Ticket View Tracker**, default 5 minutes).
- **Trusted Reverse Proxies (IPv4 & IPv6):** Resolves `X-Forwarded-For` only when the connection comes from an explicitly configured proxy IP or CIDR range (rejects global `/0` ranges).
- **LGPD / GDPR Retention & Cleanup:**
  - Configurable retention period (default **180 days**, `0` to disable) enforced via a dedicated `CronTask` (`cronPurgeOldViews`) using InnoDB-friendly batch deletes.
  - Automatic cleanup when a **ticket** is permanently purged.
  - Automatic cleanup of all associated view records and IPs when a **user** is permanently purged from GLPI.
- **Impersonate-Aware:** When GLPI Impersonate mode is active, records the real actor (`getImpersonatorId()`).
- **Fail-Safe:** Database errors are logged to `php-errors` and never block ticket rendering.

## What IS and IS NOT Recorded

| Scope | Status | Notes |
| :--- | :--- | :--- |
| Ticket form opens in Web UI (`POST_SHOW_ITEM`) | **Recorded** | Aggregated per `(ticket, user)` with `view_count`, `first_seen`, `last_seen`, and `last_ip`. |
| REST / GraphQL API reads | **Not recorded** | API access does not trigger `POST_SHOW_ITEM`. |
| Search list previews & dashboards | **Not recorded** | Viewing ticket titles/content in search tables is not logged. |
| Notification emails & document downloads | **Not recorded** | Happen outside GLPI's Web UI ticket view hook. |

## Installation

1. Download `ticketviewtracker-1.1.1.zip` from [Releases](https://github.com/PSilva001/ticketviewtracker/releases) and extract it into `<glpi_root>/plugins/` (resulting in `plugins/ticketviewtracker/`).
2. In GLPI, go to **Setup > Plugins**, click **Install** and **Enable**.
3. Configure retention, debounce, and trusted proxies under **Setup > General > Ticket View Tracker**.

## Free vs. Pro

Both editions share **GPLv3+** licensing, GLPI 11.0.x compatibility, zero-telemetry design, and Web UI read-access scope.

| Capability | Free (v1.1.1) | Pro |
| :--- | :--- | :--- |
| Per-ticket **Views** tab (`view_count`, `first_seen`, `last_seen`, `last_ip`) | Included | Included |
| Granular profile right, trusted reverse proxies (IPv4/IPv6 CIDR) & retention (`CronTask`) | Included | Included |
| Automatic cleanup on ticket & user purge (LGPD/GDPR) | Included | Included |
| **Append-only audit trail** (every recorded view event preserved) | — | Included |
| **Global audit reports & streaming CSV export** | — | Included |
| **SIEM forwarding** (local NDJSON file & Syslog RFC 5424 TCP/TLS) | — | Included |
| **Offline Ed25519 subscription key** (air-gap ready) | N/A | Included |
| **Scoped email support & GLPI 11.0.x compatibility updates** | Community | Included |

For enterprise compliance documentation and integration guides:
- **Product & 14-Day Evaluation:** https://psilva001.github.io/ticketviewtrackerpro/
- **Security & Compliance Brief (PDF):** https://psilva001.github.io/ticketviewtrackerpro/brief.html
- **SIEM & Reverse Proxy Guide:** https://psilva001.github.io/ticketviewtrackerpro/siem.html

## License

Licensed under the [GNU General Public License v3.0](LICENSE) or later.
