<?php

namespace Tests\Unit\Pwa;

use RuntimeException;

final class ServiceWorkerCacheTest
{
    public static function run(): void
    {
        $source = file_get_contents(dirname(__DIR__, 3) . '/public/sw.js');
        if ($source === false) {
            throw new RuntimeException('Cannot inspect service worker.');
        }

        foreach ([
            'const VERSION = "v1.4.0"',
            'url.pathname.endsWith(".webmanifest")',
            'HTML et API sont toujours lus depuis le réseau',
        ] as $expected) {
            if (!str_contains($source, $expected)) {
                throw new RuntimeException('Service worker misses: ' . $expected);
            }
        }
        foreach ([
            'PRECACHE_URLS',
            'isApiGET',
            'req.mode === "navigate" && res',
        ] as $forbidden) {
            if (str_contains($source, $forbidden)) {
                throw new RuntimeException('Service worker can cache private response: ' . $forbidden);
            }
        }
    }
}
