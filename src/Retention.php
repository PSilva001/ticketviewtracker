<?php

namespace GlpiPlugin\Ticketviewtracker;

use CommonGLPI;
use CronTask;

class Retention extends CommonGLPI
{
    public const TASK_NAME = 'PurgeOldViews';

    public static function cronInfo(string $name): array
    {
        if ($name === self::TASK_NAME) {
            return [
                'description' => __('Purge ticket view records older than the configured retention period', 'ticketviewtracker'),
                'parameter'   => __('Batch size per delete query', 'ticketviewtracker'),
            ];
        }

        return [];
    }

    public static function cronPurgeOldViews(CronTask $task): int
    {
        global $DB;

        $config = Config::getConfig();
        $days   = (int) ($config['retention_days'] ?? 180);

        if ($days <= 0) {
            return 0;
        }

        $batchSize    = max(100, min(10000, (int) ($task->fields['param'] ?? 1000)));
        $maxBatches   = 50;
        $totalDeleted = 0;
        $hasMore      = false;
        $table        = 'glpi_plugin_ticketviewtracker_views';

        for ($i = 0; $i < $maxBatches; $i++) {
            $sql = "
                DELETE FROM `{$table}`
                WHERE `last_seen` < (NOW() - INTERVAL {$days} DAY)
                LIMIT {$batchSize}
            ";
            $DB->doQuery($sql);
            $affected      = (int) $DB->affectedRows();
            $totalDeleted += $affected;

            if ($affected < $batchSize) {
                break;
            }

            if ($i === $maxBatches - 1) {
                $hasMore = true;
            }
        }

        if ($totalDeleted > 0) {
            $task->addVolume($totalDeleted);
            return $hasMore ? -1 : 1;
        }

        return 0;
    }
}
