<?php
namespace App\Consultant\core\Http;

/** Lightweight explicit store for tests and non-HTTP callers. */
final class ArrayHttpCacheStore implements HttpCacheStoreInterface
{
    private array $entries = [];
    public function get(string $key): ?array { return $this->entries[$key] ?? null; }
    public function put(string $key, array $entry): void { $this->entries[$key] = $entry; }
    public function forget(string $key): void { unset($this->entries[$key]); }
    public function forgetByPrefix(string $prefix): void { foreach (array_keys($this->entries) as $key) if (str_starts_with($key, $prefix)) unset($this->entries[$key]); }
}
