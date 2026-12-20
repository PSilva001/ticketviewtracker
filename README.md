# Ticket View Tracker for GLPI

A lightweight, security-focused GLPI plugin that tracks **who opened a ticket, how many times, when, and from which IP address** — directly inside a dedicated **Views** tab on each ticket.

Built and tested for **GLPI 11.0.x** (PHP 8.2+).

## Features (v1.0.0)

- **Dedicated Views Tab:** Adds a **Views** tab on each ticket displaying user full name, login, view count, first seen, last seen, and IP address (`REMOTE_ADDR`).
- **Admin-Only Access:** Tab visibility is restricted to users with GLPI `config` UPDATE rights.
- **5-Minute Debounce:** Prevents view-count inflation on repeated page refreshes within a 5-minute window.
- **Automatic Cleanup:** Purging a ticket automatically removes its associated records from `glpi_plugin_ticketviewtracker_views`.
- **Fail-Safe:** Database errors never block ticket rendering.

## What IS and IS NOT Recorded

| Scope | Status | Notes |
| :--- | :--- | :--- |
| Ticket form opens in Web UI (`POST_SHOW_ITEM`) | **Recorded** | Aggregated per `(ticket, user)` with `view_count`, `first_seen`, `last_seen`, and `last_ip`. |
| REST / GraphQL API reads | **Not recorded** | API access does not trigger `POST_SHOW_ITEM`. |
| Search list previews & dashboards | **Not recorded** | Viewing ticket titles/content in search tables is not logged. |
| Notification emails & document downloads | **Not recorded** | Happen outside GLPI's Web UI ticket view hook. |

## Installation

1. Download `ticketviewtracker-1.0.0.tar.bz2` from [Releases](https://github.com/PSilva001/ticketviewtracker/releases) and extract it into `<glpi_root>/plugins/` (resulting in `plugins/ticketviewtracker/`).
2. In GLPI, go to **Setup > Plugins**, click **Install** and **Enable**.

## Free vs. Pro

Both editions share **GPLv3+** licensing, GLPI 11.0.x compatibility, zero-telemetry design, and Web UI read-access scope.

| Capability | Free (v1.0.0) | Pro (v1.0.1) |
| :--- | :--- | :--- |
| Per-ticket **Views** tab (`view_count`, `first_seen`, `last_seen`, `last_ip`) | Included | Included |
| Granular profile right, trusted reverse proxies & retention (`CronTask`) | Planned (v1.1) | Included |
| **Append-only audit trail** (every recorded view event preserved) | — | Included |
| **Impersonator tracking** (records both effective user and real actor) | — | Included |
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
