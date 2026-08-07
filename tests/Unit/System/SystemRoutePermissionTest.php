<?php

namespace Tests\Unit\System;

use RuntimeException;

final class SystemRoutePermissionTest
{
    public static function run(): void
    {
        $root = dirname(__DIR__, 3);
        $routes = file_get_contents($root . '/src/core/Bootstrap/Routes/System/SystemRoutes.php');
        $middleware = file_get_contents($root . '/src/app/Http/Middleware/AuthMiddleware.php');

        if ($routes === false || $middleware === false) {
            throw new RuntimeException('Cannot inspect system route authorization.');
        }

        self::routeHasPermission($routes, 'GET', '/system/db-setup', 'consultant.db_provision');
        self::routeHasPermission($routes, 'POST', '/system/params', 'consultant.system_config_manage');
        self::routeHasPermission($routes, 'POST', '/system/kpi-thresholds', 'consultant.system_config_manage');

        foreach ([
            'http_response_code(403)',
            'in_array($requiredPerm, $perms, true)',
        ] as $required) {
            if (!str_contains($middleware, $required)) {
                throw new RuntimeException('Authorization middleware does not strictly deny missing or unrelated permissions.');
            }
        }

        self::denied(self::probe('consultant.system_config_manage', []), 'missing permission must return 403');
        self::same('200:allowed', self::probe('consultant.system_config_manage', ['consultant.system_config_manage']), 'matching permission must allow access');
        self::denied(self::probe('consultant.system_config_manage', ['consultant.db_provision']), 'different permission must return 403');
        self::same('200:allowed', self::probe('consultant.db_provision', ['consultant.db_provision']), 'db provisioning permission must allow access');
    }

    private static function routeHasPermission(string $routes, string $method, string $path, string $permission): void
    {
        $pattern = '/addRoute\(\'' . preg_quote($method, '/') . '\',\s*\''
            . preg_quote($path, '/') . '\',\s*\[(?:(?!\]\);).)*\'permission\'\s*=>\s*\''
            . preg_quote($permission, '/') . '\'/s';

        if (preg_match($pattern, $routes) !== 1) {
            throw new RuntimeException("$method $path must require $permission");
        }
    }

    private static function probe(string $required, array $permissions): string
    {
        $fixture = dirname(__DIR__, 2) . '/Fixtures/system-route-permission-probe.php';
        $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($fixture) . ' '
            . escapeshellarg($required) . ' ' . escapeshellarg(implode(',', $permissions));
        $output = shell_exec($command);

        if ($output === null) {
            throw new RuntimeException('Cannot execute authorization probe.');
        }
        return trim($output);
    }

    private static function same(string $expected, string $actual, string $message): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException($message . "; got $actual");
        }
    }

    private static function denied(string $actual, string $message): void
    {
        if (!str_ends_with($actual, '403:denied')) {
            throw new RuntimeException($message . "; got $actual");
        }
    }
}
