<?php

use Glpi\Plugin\Hooks;
use GlpiPlugin\Ticketviewtracker\Profile;
use GlpiPlugin\Ticketviewtracker\TicketView;
use GlpiPlugin\Ticketviewtracker\Config;
use GlpiPlugin\Ticketviewtracker\Retention;

define('PLUGIN_TICKETVIEWTRACKER_VERSION', '1.1.1');

function plugin_init_ticketviewtracker(): void
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS[Hooks::CSRF_COMPLIANT]['ticketviewtracker'] = true;

    if (!Plugin::isPluginActive('ticketviewtracker')) {
        return;
    }

    Plugin::registerClass(Profile::class, [
        'addtabon' => [\Profile::class],
    ]);

    Plugin::registerClass(Config::class, [
    'addtabon' => [\Config::class],
    ]);

    Plugin::registerClass(Retention::class);

    $PLUGIN_HOOKS[Hooks::CONFIG_PAGE]['ticketviewtracker'] = 'front/config.form.php';

    Plugin::registerClass(TicketView::class, [
        'addtabon' => [Ticket::class],
    ]);

    $PLUGIN_HOOKS[Hooks::POST_SHOW_ITEM]['ticketviewtracker'] = [
        TicketView::class,
        'trackView',
    ];

    $PLUGIN_HOOKS[Hooks::ITEM_PURGE]['ticketviewtracker'] = [
        Ticket::class => [TicketView::class, 'purgeForTicket'],
        User::class   => [TicketView::class, 'purgeForUser'],
    ];
}

function plugin_version_ticketviewtracker(): array
{
    return [
        'name'         => 'Ticket View Tracker',
        'version'      => PLUGIN_TICKETVIEWTRACKER_VERSION,
        'author'       => 'Pedro Silva',
        'license'      => 'GPLv3+',
        'homepage'     => 'https://github.com/PSilva001/ticketviewtracker',
        'requirements' => [
            'glpi' => [
                'min' => '11.0',
                'max' => '11.0.99',
            ],
            'php' => [
                'min' => '8.2',
            ],
        ],
    ];
}

function plugin_ticketviewtracker_check_prerequisites(): bool
{
    if (version_compare(GLPI_VERSION, '11.0', 'lt')) {
        echo __('This plugin requires GLPI >= 11.0', 'ticketviewtracker');
        return false;
    }

    return true;
}

function plugin_ticketviewtracker_check_config(): bool
{
    return true;
}
