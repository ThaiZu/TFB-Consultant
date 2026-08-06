<?php
namespace Tests\Unit\Pnl;

use RuntimeException;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class ShopListPnlIntegrationTest
{
    public static function run(): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 3) . '/src/app/Views'), ['cache' => false]);
        $html = $twig->render('shop/list.twig', [
            'ROOT' => '', 'translations' => [], 'lang_code' => 'pl', 'current_user' => [],
            'shops' => [['id' => 7, 'name' => 'Sklep testowy', 'city' => 'Warszawa']],
            'active_nav' => 'shops',
        ]);

        self::contains($html, 'href="/dashboard/pnl?shop_id=7"', 'shop list must preserve the selected shop on the T5b screen');
        self::notContains($html, '/consultant/shops/', 'rendered shop list must not contain per-shop consultant endpoints');
        self::notContains($html, 'ConsultantAjax.load', 'rendered shop list must not lazy-load P&L per expanded shop');
    }

    private static function contains(string $contents, string $needle, string $message): void
    {
        if (!str_contains($contents, $needle)) throw new RuntimeException($message);
    }

    private static function notContains(string $contents, string $needle, string $message): void
    {
        if (str_contains($contents, $needle)) throw new RuntimeException($message);
    }
}
