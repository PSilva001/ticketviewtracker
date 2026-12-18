<?php

use GlpiPlugin\Ticketviewtracker\Profile;
use GlpiPlugin\Ticketviewtracker\Config;
use GlpiPlugin\Ticketviewtracker\Retention;

function plugin_ticketviewtracker_install(): bool
{
    global $DB;

    $table     = 'glpi_plugin_ticketviewtracker_views';
    $migration = new Migration(PLUGIN_TICKETVIEWTRACKER_VERSION);
    $charset   = DBConnection::getDefaultCharset();
    $collation = DBConnection::getDefaultCollation();
    $sign      = DBConnection::getDefaultPrimaryKeySignOption();

    if (!$DB->tableExists($table)) {
        $sql = "
            CREATE TABLE `{$table}` (
                `id` INT {$sign} NOT NULL AUTO_INCREMENT,
                `itemtype` VARCHAR(100) NOT NULL DEFAULT 'Ticket',
                `items_id` INT {$sign} NOT NULL,
                `entities_id` INT {$sign} NOT NULL DEFAULT 0,
                `users_id` INT {$sign} NOT NULL,
                `view_count` INT UNSIGNED NOT NULL DEFAULT 1,
                `first_seen` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `last_seen` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `last_ip` VARCHAR(45) DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_item_user` (`itemtype`, `items_id`, `users_id`),
                KEY `idx_entity_last_seen` (`entities_id`, `last_seen`),
                KEY `idx_last_seen` (`last_seen`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC;
        ";
        $DB->doQuery($sql);
    } else {
        // Migração v1.0 -> v1.1
        if ($DB->fieldExists($table, 'tickets_id') && !$DB->fieldExists($table, 'items_id')) {
            $migration->dropKey($table, 'uniq_ticket_user');
            $migration->dropKey($table, 'idx_tickets_id');
            $migration->changeField($table, 'tickets_id', 'items_id', "INT {$sign} NOT NULL");
        }

        if (!$DB->fieldExists($table, 'itemtype')) {
            $migration->addField($table, 'itemtype', "VARCHAR(100) NOT NULL DEFAULT 'Ticket'", ['after' => 'id']);
        }

        if (!$DB->fieldExists($table, 'entities_id')) {
            $migration->addField($table, 'entities_id', "INT {$sign} NOT NULL DEFAULT 0", ['after' => 'items_id']);
        }

        $migration->addKey($table, ['itemtype', 'items_id', 'users_id'], 'uniq_item_user', 'UNIQUE');
        $migration->addKey($table, ['entities_id', 'last_seen'], 'idx_entity_last_seen');
        $migration->migrationOneTable($table);

        // Preenche entities_id nos registos antigos da v1.0
        $DB->doQuery("
            UPDATE `{$table}` AS v
            INNER JOIN `glpi_tickets` AS t ON t.`id` = v.`items_id`
            SET v.`entities_id` = t.`entities_id`
            WHERE v.`itemtype` = 'Ticket' AND v.`entities_id` = 0
        ");
    }

    Profile::installRights();
    Config::installDefaults();
    CronTask::register(
    	Retention::class,
    	Retention::TASK_NAME,
    	DAY_TIMESTAMP,
    [
        'param' => 1000,
        'mode'  => CronTask::MODE_EXTERNAL,
    ]
);
    return true;
}

function plugin_ticketviewtracker_uninstall(): bool
{
    global $DB;

    $table = 'glpi_plugin_ticketviewtracker_views';
    if ($DB->tableExists($table)) {
        $DB->doQuery("DROP TABLE `{$table}`");
    }

    Profile::uninstallRights();
    Config::uninstallConfig();
    CronTask::unregister('ticketviewtracker');
    return true;
}
