<?php
namespace App\Consultant\core\Http;

/** Session-backed cache: PHP keeps each browser session isolated from other users. */
final class SessionHttpCacheStore implements HttpCacheStoreInterface
{
    private const SESSION_KEY = '_consultant_http_etag_cache';

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) session_start();
    }

    public function get(string $key): ?array { return $_SESSION[self::SESSION_KEY][$key] ?? null; }
    public function put(string $key, array $entry): void { $_SESSION[self::SESSION_KEY][$key] = $entry; }
    public function forget(string $key): void { unset($_SESSION[self::SESSION_KEY][$key]); }
    public function forgetByPrefix(string $prefix): void
    {
        foreach (array_keys($_SESSION[self::SESSION_KEY] ?? []) as $key) if (str_starts_with($key, $prefix)) unset($_SESSION[self::SESSION_KEY][$key]);
    }
}
