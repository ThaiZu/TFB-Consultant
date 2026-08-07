<?php

namespace Tests\Unit\Db;

use RuntimeException;

final class SchemaProvisioningTest
{
    public static function run(): void
    {
        $root = dirname(__DIR__, 3);
        $repositories = glob($root . '/src/app/Repositories/*/*Repository.php') ?: [];

        foreach ($repositories as $repository) {
            $source = file_get_contents($repository);
            if ($source === false) {
                throw new RuntimeException('Cannot inspect ' . $repository);
            }
            if (str_contains($source, '$this->ensureSchema();')) {
                throw new RuntimeException('Runtime repository invokes ensureSchema: ' . $repository);
            }
        }

        $setup = file_get_contents($root . '/src/app/Http/Controllers/System/DbSetupController.php');
        foreach ([
            'mac_consultant_param', 'mac_shop_monthly_pnl', 'mac_kpi_threshold',
            'mac_consultant_visit', 'mac_consultant_lever_action', 'mac_network_day',
            'mac_consultant_perf', 'mac_task_review', 'mac_checklist_day_snapshot',
            'mac_report_share',
        ] as $table) {
            if ($setup === false || !str_contains($setup, $table)) {
                throw new RuntimeException('Explicit provisioning omits ' . $table);
            }
        }
    }
}
