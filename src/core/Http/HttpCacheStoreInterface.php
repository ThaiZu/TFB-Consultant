<?php
namespace App\Consultant\core\Http;

interface HttpCacheStoreInterface
{
    public function get(string $key): ?array;
    public function put(string $key, array $entry): void;
    public function forget(string $key): void;
    public function forgetByPrefix(string $prefix): void;
}
