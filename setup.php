<?php

use Glpi\Plugin\Hooks;
use GlpiPlugin\Ticketviewtracker\TicketView;

define('PLUGIN_TICKETVIEWTRACKER_VERSION', '1.0.0');

function plugin_init_ticketviewtracker(): void
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['ticketviewtracker'] = true;

    if (!Plugin::isPluginActive('ticketviewtracker')) {
        return;
    }

    Plugin::registerClass(TicketView::class, [
        'addtabon' => [Ticket::class],
    ]);

    $PLUGIN_HOOKS[Hooks::POST_SHOW_ITEM]['ticketviewtracker'] = [
        TicketView::class,
        'trackView',
    ];

    $PLUGIN_HOOKS[Hooks::ITEM_PURGE]['ticketviewtracker'] = [
        Ticket::class => [TicketView::class, 'purgeForTicket'],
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
                'max' => '12.99',
            ],
        ],
    ];
}

function plugin_ticketviewtracker_check_prerequisites(): bool
{
    return true;
}

function plugin_ticketviewtracker_check_config(): bool
{
    return true;
}
