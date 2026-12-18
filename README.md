# Ticket View Tracker for GLPI

A lightweight, security-focused GLPI plugin that tracks **who opened a ticket, how many times, when, and from which IP address** — directly inside a dedicated **Views** tab on each ticket.

Built and tested for **GLPI 11.0.x** (PHP 8.2+).

## Features (v1.1)

- **Dedicated Profile Right (`Ticket View Audit Log`):** Granular `Read` permission managed per profile under *Administration > Profiles*.
- **Impersonate-Safe Tracking:** When an administrator impersonates another user, the plugin records the **real actor** (`Session::getImpersonatorId()`), not the impersonated account.
- **Session-Based Debounce:** Configurable debounce window (default: 5 minutes) stored in `$_SESSION` to prevent database write amplification on repeated page refreshes or tab switches.
- **Trusted Reverse Proxies:** Supports exact IPs and CIDR ranges (IPv4/IPv6) to resolve `X-Forwarded-For` safely. **Empty by default** to prevent IP spoofing on direct LAN installations; rejects overly broad ranges (`0.0.0.0/0`, `::/0`).
- **Automated Retention (`CronTask`):** Scheduled `PurgeOldViews` automatic action deletes records in batches (1,000 rows per query) once older than the configured retention period (default: 180 days).
- **Native GLPI 11 UI:** Rendered with Twig templates and isolated from ticket purge failures via fail-safe error handling.

## What IS and IS NOT Recorded

Be explicit about audit scope before relying on this plugin:

| Scope | Status | Notes |
| :--- | :--- | :--- |
| Ticket form opens in Web UI (`POST_SHOW_ITEM`) | **Recorded** | Aggregated per `(ticket, user)` with `view_count`, `first_seen`, `last_seen`, and `last_ip`. |
| REST / GraphQL API reads | **Not recorded** | API access does not trigger `POST_SHOW_ITEM`. |
| Search list previews & dashboards | **Not recorded** | Viewing ticket titles/content in search tables is not logged. |
| Notification emails | **Not recorded** | Email delivery and opens happen outside GLPI's web UI. |
| Document downloads & search exports | **Not recorded** | GLPI 11 does not expose stable core hooks for these actions. |

**Important operational notes:**
- **`last_seen` semantics:** Because of session debouncing, `last_seen` reflects the *last recorded* view (may lag by up to the configured debounce window).
- **Retention semantics:** `PurgeOldViews` evaluates `last_seen`. A ticket viewed recently retains its original `first_seen` timestamp until the row becomes inactive for the full retention period.
- **Ticket purge:** Purging a ticket permanently removes its associated rows from `glpi_plugin_ticketviewtracker_views`.

## Installation & Upgrade

1. Clone or extract the plugin into `<glpi_root>/plugins/ticketviewtracker`.
2. In GLPI, go to **Setup > Plugins**, click **Install** (or **Upgrade** from v1.0) and **Activate**.
3. **Log out and log back in:** GLPI caches profile rights in the active session; administrators must re-authenticate once after installation to see the **Views** tab.
4. Configure retention, debounce, and (if behind a reverse proxy) trusted proxies under **Setup > General > Ticket View Tracker**.
5. **System Cron:** `PurgeOldViews` uses `CLI` mode (`MODE_EXTERNAL`). Ensure your server's system cron is running GLPI's `front/cron.php` regularly so retention executes automatically.

## Privacy & Compliance Notice

This plugin stores user identifiers and client IP addresses, which constitute personal data under regulations such as GDPR. Before deploying in production:
- Inform users/employees through your internal IT acceptable-use or privacy policy that ticket read-access is logged.
- Configure a retention period (`Setup > General > Ticket View Tracker`) aligned with your organization's data minimization policy.
- Restrict the **Ticket View Audit Log** right strictly to authorized audit/security profiles.

## License

Licensed under the [GNU General Public License v3.0](LICENSE) or later.
