# Ticket View Tracker for GLPI 11 & 12

Lightweight, zero-dependency audit plugin for **GLPI 11 & 12** that tracks who opened a ticket, when, and how many times — built for ITSM governance and CSIRT/security auditability without bloating the database.

## Why this plugin exists
Native GLPI logs record *modifications*, not *read access*. In environments handling sensitive requests or security incidents (CSIRT / GDPR), administrators need visibility into ticket access without installing heavy third-party suites.

## Key Engineering Decisions
- **Zero Database Bloat (`UPSERT` + 5-Minute Debounce):** Stores only **one row per `(tickets_id, users_id)` pair** using `ON DUPLICATE KEY UPDATE`. Rapid refreshes (`F5`) or tab switches within 5 minutes update `last_seen` without inflating `view_count`.
- **Fail-Safe Execution:** Tracking runs inside a guarded `try/catch` block so a database issue can never break ticket rendering.
- **Automatic Cleanup:** Hooks into `Hooks::ITEM_PURGE` to remove view records automatically when a ticket is purged.
- **Least-Privilege Visibility:** The **Views** tab is restricted to Super-Admins (`config` + `UPDATE` right) by default.

## Installation
1. Clone directly into your GLPI `plugins/` directory:

    cd /path/to/glpi/plugins
    git clone https://github.com/PSilva001/ticketviewtracker.git

2. Set web server ownership (e.g., `chown -R www-data:www-data ticketviewtracker`).
3. In GLPI, go to **Setup > Plugins**, install and enable **Ticket View Tracker**.

## License
GPLv3+

## Author
**Pedro Silva** — ITSM & Platform Engineer  
* GitHub: [PSilva001](https://github.com/PSilva001)  
* LinkedIn: [pedromosilva01](https://www.linkedin.com/in/pedromosilva01/)

  ![Ticket View Audit Log in GLPI 12](ticketviewtracker.png)
  
