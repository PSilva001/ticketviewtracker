<?php

namespace GlpiPlugin\Ticketviewtracker;

use CommonGLPI;
use Glpi\Application\View\TemplateRenderer;
use Html;
use Session;
use Ticket;
use Toolbox;
use User;

class TicketView extends CommonGLPI
{
    public const TABLE = 'glpi_plugin_ticketviewtracker_views';

    public static function trackView(array $params): void
    {
        try {
            if (!isset($params['item']) || !($params['item'] instanceof Ticket)) {
                return;
            }

            $ticket   = $params['item'];
            $items_id = (int) $ticket->getID();
            // Em modo Impersonate, regista sempre o utilizador real (quem abriu o ticket)
            $users_id = Session::isImpersonateActive()
                ? (int) Session::getImpersonatorId()
                : (int) Session::getLoginUserID();

            if ($items_id <= 0 || $users_id <= 0) {
                return;
            }

            $config          = Config::getConfig();
            $debounceMinutes = max(1, (int) ($config['debounce_minutes'] ?? 5));
            $debounceSeconds = $debounceMinutes * 60;
            $now             = time();
            $currentTime     = $_SESSION['glpi_currenttime'] ?? date('Y-m-d H:i:s');
            $itemtype        = $ticket->getType();
            $sessionKey      = "{$itemtype}:{$items_id}:{$users_id}";

            $lastRecorded = (int) ($_SESSION['plugin_ticketviewtracker_debounce'][$sessionKey] ?? 0);
            if ($lastRecorded > 0 && ($now - $lastRecorded) < $debounceSeconds) {
                return;
            }

            global $DB;

            $entities_id = (int) ($ticket->fields['entities_id'] ?? 0);
            $ip          = Config::resolveClientIp();
            $ipValue     = $ip !== '' ? $ip : null;

            $existing = $DB->request([
                'SELECT' => ['id', 'view_count', 'last_seen'],
                'FROM'   => self::TABLE,
                'WHERE'  => [
                    'itemtype' => $itemtype,
                    'items_id' => $items_id,
                    'users_id' => $users_id,
                ],
                'LIMIT'  => 1,
            ])->current();

            if ($existing === null) {
                $DB->insert(self::TABLE, [
                    'itemtype'    => $itemtype,
                    'items_id'    => $items_id,
                    'entities_id' => $entities_id,
                    'users_id'    => $users_id,
                    'view_count'  => 1,
                    'first_seen'  => $currentTime,
                    'last_seen'   => $currentTime,
                    'last_ip'     => $ipValue,
                ]);
            } else {
                $lastSeenTs    = strtotime((string) $existing['last_seen']) ?: 0;
                $currentTimeTs = strtotime($currentTime) ?: $now;
                $newViewCount  = ($currentTimeTs - $lastSeenTs) >= $debounceSeconds
                    ? ((int) $existing['view_count'] + 1)
                    : (int) $existing['view_count'];

                $DB->update(
                    self::TABLE,
                    [
                        'entities_id' => $entities_id,
                        'view_count'  => $newViewCount,
                        'last_seen'   => $currentTime,
                        'last_ip'     => $ipValue,
                    ],
                    ['id' => (int) $existing['id']]
                );
            }

            // Marca debounce apenas após sucesso na BD e poda entradas antigas se o array crescer
            $_SESSION['plugin_ticketviewtracker_debounce'][$sessionKey] = $now;
            if (count($_SESSION['plugin_ticketviewtracker_debounce']) > 200) {
                $cutoff = $now - $debounceSeconds;
                $_SESSION['plugin_ticketviewtracker_debounce'] = array_filter(
                    $_SESSION['plugin_ticketviewtracker_debounce'],
                    static fn (int $ts): bool => $ts >= $cutoff
                );
            }
        } catch (\Throwable $e) {
            Toolbox::logInFile(
                'php-errors',
                sprintf('[ticketviewtracker] Failed to record view: %s', $e->getMessage())
            );
        }
    }

    public static function purgeForTicket(Ticket $ticket): void
    {
        try {
            global $DB;

            $items_id = (int) $ticket->getID();
            if ($items_id <= 0) {
                return;
            }

            $DB->delete(self::TABLE, [
                'itemtype' => $ticket->getType(),
                'items_id' => $items_id,
            ]);
        } catch (\Throwable $e) {
            Toolbox::logInFile(
                'php-errors',
                sprintf('[ticketviewtracker] Failed to purge views for Ticket #%d: %s', (int) $ticket->getID(), $e->getMessage())
            );
        }
    }

    public static function purgeForUser(User $user): void
    {
        try {
            global $DB;

            $users_id = (int) $user->getID();
            if ($users_id <= 0) {
                return;
            }

            $DB->delete(self::TABLE, [
                'users_id' => $users_id,
            ]);
        } catch (\Throwable $e) {
            Toolbox::logInFile(
                'php-errors',
                sprintf('[ticketviewtracker] Failed to purge views for User #%d: %s', (int) $user->getID(), $e->getMessage())
            );
        }
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0): string
    {
        if (!($item instanceof Ticket)) {
            return '';
        }

        if (!Session::haveRight(Profile::RIGHTNAME, READ)) {
            return '';
        }

        $entities_id = (int) ($item->fields['entities_id'] ?? 0);
        if (!Session::haveAccessToEntity($entities_id)) {
            return '';
        }

        $count = countElementsInTable(self::TABLE, [
            'itemtype' => $item->getType(),
            'items_id' => (int) $item->getID(),
        ]);

        return self::createTabEntry(__('Views', 'ticketviewtracker'), $count);
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0): bool
    {
        if (!($item instanceof Ticket)) {
            return false;
        }

        if (!Session::haveRight(Profile::RIGHTNAME, READ)) {
            return false;
        }

        $entities_id = (int) ($item->fields['entities_id'] ?? 0);
        if (!Session::haveAccessToEntity($entities_id)) {
            return false;
        }

        global $DB;

        $iterator = $DB->request([
            'SELECT' => [
                self::TABLE . '.view_count',
                self::TABLE . '.first_seen',
                self::TABLE . '.last_seen',
                self::TABLE . '.last_ip',
                'glpi_users.name AS username',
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
                self::TABLE . '.itemtype' => $item->getType(),
                self::TABLE . '.items_id' => (int) $item->getID(),
            ],
            'ORDER' => [
                self::TABLE . '.last_seen DESC',
            ],
        ]);

        $views = [];
        foreach ($iterator as $row) {
            $fullName = trim(($row['firstname'] ?? '') . ' ' . ($row['realname'] ?? ''));
            $views[]  = [
                'display_name' => $fullName !== '' ? $fullName : ($row['username'] ?: __('Unknown user', 'ticketviewtracker')),
                'username'     => $row['username'] ?? '',
                'view_count'   => (int) $row['view_count'],
                'first_seen'   => Html::convDateTime($row['first_seen']),
                'last_seen'    => Html::convDateTime($row['last_seen']),
                'last_ip'      => $row['last_ip'] ?? '',
            ];
        }

        TemplateRenderer::getInstance()->display('@ticketviewtracker/views_tab.html.twig', [
            'views' => $views,
        ]);

        return true;
    }
}
