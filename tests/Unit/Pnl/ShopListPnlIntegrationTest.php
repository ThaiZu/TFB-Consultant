<?php
namespace Tests\Unit\Pnl;
use App\Consultant\core\Twig\AppExtension;

use RuntimeException;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class ShopListPnlIntegrationTest
{
    public static function run(): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 3) . '/src/app/Views'), ['cache' => false]);
        $twig->addExtension(new AppExtension([]));
        $html = $twig->render('shop/list.twig', [
            'ROOT' => '', 'translations' => [], 'lang_code' => 'pl', 'current_user' => [],
            'shops' => [['id' => 7, 'name' => 'Sklep testowy', 'city' => 'Warszawa']],
            'active_nav' => 'shops',
        ]);

        self::contains($html, 'data-shop-id="7"', 'shop list must expose the selected shop to the inline P&L panel');
        self::contains($html, "q.get('focus')", 'shop list must preserve deep-link focus for a selected shop');
        self::contains($html, "/consultant/shops/' + shopId + '/pnl", 'inline P&L must use the consultant P&L endpoint');
        self::contains($html, 'ConsultantAjax.load', 'inline P&L must load only after the user expands a shop');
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
