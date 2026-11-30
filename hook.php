<?php

function plugin_ticketviewtracker_install(): bool
{
    global $DB;

    $table = 'glpi_plugin_ticketviewtracker_views';

    if (!$DB->tableExists($table)) {
        $sql = "
            CREATE TABLE `{$table}` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `tickets_id` INT UNSIGNED NOT NULL,
                `users_id` INT UNSIGNED NOT NULL,
                `view_count` INT UNSIGNED NOT NULL DEFAULT 1,
                `first_seen` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `last_seen` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `last_ip` VARCHAR(45) DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_ticket_user` (`tickets_id`, `users_id`),
                KEY `idx_tickets_id` (`tickets_id`),
                KEY `idx_last_seen` (`last_seen`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        $DB->doQuery($sql);
    }

    return true;
}

function plugin_ticketviewtracker_uninstall(): bool
{
    global $DB;

    $table = 'glpi_plugin_ticketviewtracker_views';
    if ($DB->tableExists($table)) {
        $DB->doQuery("DROP TABLE `{$table}`");
    }

    return true;
}
