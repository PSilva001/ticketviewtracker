<?php

namespace GlpiPlugin\Ticketviewtracker;

use CommonGLPI;
use Session;
use Ticket;

class TicketView extends CommonGLPI
{
    private const TABLE = 'glpi_plugin_ticketviewtracker_views';

    public static function canViewTab(): bool
    {
        return Session::haveRight('config', UPDATE);
    }

    public static function trackView(array $params): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }

        $item = $params['item'] ?? null;
        if (!($item instanceof Ticket) || $item->isNewItem()) {
            return;
        }

        $users_id = (int) Session::getLoginUserID();
        if ($users_id <= 0) {
            return;
        }

        $tickets_id = (int) $item->getID();
        $ip         = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

        try {
            global $DB;
            $ip_esc = $DB->escape($ip);
            $table  = self::TABLE;

            $sql = "
                INSERT INTO `{$table}` (`tickets_id`, `users_id`, `view_count`, `first_seen`, `last_seen`, `last_ip`)
                VALUES ({$tickets_id}, {$users_id}, 1, NOW(), NOW(), '{$ip_esc}')
                ON DUPLICATE KEY UPDATE
                    `view_count` = IF(`last_seen` < (NOW() - INTERVAL 5 MINUTE), `view_count` + 1, `view_count`),
                    `last_seen`  = NOW(),
                    `last_ip`    = VALUES(`last_ip`)
            ";
            $DB->doQuery($sql);
        } catch (\Throwable $e) {
            // Fail-safe: never block ticket rendering on DB error
        }
    }

    public static function purgeForTicket(Ticket $ticket): void
    {
        try {
            global $DB;
            $DB->delete(self::TABLE, ['tickets_id' => (int) $ticket->getID()]);
        } catch (\Throwable $e) {
        }
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0): string
    {
        if (!($item instanceof Ticket) || $item->isNewItem() || !self::canViewTab()) {
            return '';
        }

        global $DB;
        $row = $DB->request([
            'COUNT' => 'cpt',
            'FROM'  => self::TABLE,
            'WHERE' => ['tickets_id' => (int) $item->getID()],
        ])->current();

        $count = (int) ($row['cpt'] ?? 0);

        return self::createTabEntry('Views', $count);
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0): bool
    {
        if (!($item instanceof Ticket) || !self::canViewTab()) {
            return false;
        }

        global $DB;

        $iterator = $DB->request([
            'SELECT' => [
                self::TABLE . '.view_count',
                self::TABLE . '.first_seen',
                self::TABLE . '.last_seen',
                self::TABLE . '.last_ip',
                'glpi_users.name AS login',
                'glpi_users.firstname',
                'glpi_users.realname',
            ],
            'FROM' => self::TABLE,
            'LEFT JOIN' => [
                'glpi_users' => [
                    'ON' => [
                        self::TABLE  => 'users_id',
                        'glpi_users' => 'id',
                    ],
                ],
            ],
            'WHERE' => [
                self::TABLE . '.tickets_id' => (int) $item->getID(),
            ],
            'ORDER' => [
                self::TABLE . '.last_seen DESC',
            ],
        ]);

        echo '<div class="card">';
        echo '<div class="card-header"><h3 class="card-title">Ticket View Audit Log</h3></div>';

        if (count($iterator) === 0) {
            echo '<div class="card-body text-muted">No views recorded yet.</div></div>';
            return true;
        }

        echo '<div class="table-responsive">';
        echo '<table class="table table-striped table-hover card-table">';
        echo '<thead><tr>'
           . '<th>User</th>'
           . '<th>Login</th>'
           . '<th class="text-end">Views</th>'
           . '<th>First Seen</th>'
           . '<th>Last Seen</th>'
           . '<th>IP Address</th>'
           . '</tr></thead><tbody>';

        foreach ($iterator as $row) {
            $fullname = trim(($row['firstname'] ?? '') . ' ' . ($row['realname'] ?? ''));
            if ($fullname === '') {
                $fullname = $row['login'] ?? 'Unknown';
            }

            echo '<tr>'
               . '<td>' . htmlspecialchars($fullname, ENT_QUOTES, 'UTF-8') . '</td>'
               . '<td><code>' . htmlspecialchars((string) ($row['login'] ?? ''), ENT_QUOTES, 'UTF-8') . '</code></td>'
               . '<td class="text-end"><strong>' . (int) $row['view_count'] . '</strong></td>'
               . '<td>' . htmlspecialchars((string) $row['first_seen'], ENT_QUOTES, 'UTF-8') . '</td>'
               . '<td>' . htmlspecialchars((string) $row['last_seen'], ENT_QUOTES, 'UTF-8') . '</td>'
               . '<td><code>' . htmlspecialchars((string) ($row['last_ip'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</code></td>'
               . '</tr>';
        }

        echo '</tbody></table></div></div>';

        return true;
    }
}
