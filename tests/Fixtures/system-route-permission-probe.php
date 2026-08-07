<?php

require dirname(__DIR__) . '/bootstrap.php';
require dirname(__DIR__, 2) . '/src/core/Support/functions.php';

use App\Consultant\app\Http\Middleware\AuthMiddleware;
use App\Consultant\app\Services\Auth\AuthService;
use App\Consultant\app\Services\Auth\JwtService;
use App\Consultant\core\Cookie\CookieManager;

final class SystemPermissionProbeAuthService extends AuthService
{
    public function __construct() {}

    public function ensureValidSession(): bool
    {
        return true;
    }
}

$required = (string)($argv[1] ?? '');
$permissions = array_values(array_filter(explode(',', (string)($argv[2] ?? ''))));
$payload = rtrim(strtr(base64_encode(json_encode([
    'usr_id' => 1,
    'usr_dn' => 'Permission probe',
    'usr_ln' => 'pl',
    'perms' => $permissions,
])), '+/', '-_'), '=');
$_COOKIE['consultant_access_token'] = 'header.' . $payload . '.signature';

$allowed = false;
http_response_code(200);
register_shutdown_function(static function () use (&$allowed): void {
    echo http_response_code() . ':' . ($allowed ? 'allowed' : 'denied');
});

$middleware = new AuthMiddleware(
    new SystemPermissionProbeAuthService(),
    new JwtService(),
    new CookieManager()
);
$middleware->handle($required);
$allowed = true;
