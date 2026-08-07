<?php

namespace Tests\Unit\Claim;

use App\Consultant\app\Repositories\Shop\ShopSalesRepository;
use App\Consultant\app\Http\Controllers\Claim\ClaimController;
use App\Consultant\app\Repositories\Claim\ClaimRepository;
use App\Consultant\app\Repositories\Shop\ShopRepository;
use App\Consultant\app\Services\Claim\ClaimService;
use App\Consultant\app\Services\Shop\ShopService;
use App\Consultant\core\Http\ApiClient;
use App\Consultant\core\Twig\AppExtension;
use RuntimeException;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class ClaimControllerIntegrationTest
{
    public static function run(): void
    {
        self::allKeepsShopSelectorAndUsesBatch(); self::emptyBatchKeepsShopSelector(); self::batchTransportFailureKeepsShopSelector(); self::failureViewRendersAlertInsteadOfEmptyState(); self::allViewKeepsSelectorAndFullCards(); self::singleShopUsesOnlyRequiredRequests();
    }

    private static function allKeepsShopSelectorAndUsesBatch(): void
    {
        [$api, $controller] = self::screen(['shops' => [['shop_id' => 7, 'complaints' => [['id' => 1, 'status' => 'NEW']]]]]);
        $_GET = ['shop_id' => 'all', 'status' => 'NEW', 'from' => '2026-02-01', 'to' => '2026-02-28']; $controller->index();
        self::same(['/consultant/shops', '/consultant/shops/material-complaints?status=NEW&from=2026-02-01&to=2026-02-28'], $api->endpoints, 'all screen keeps its shop selector and forwards all filters to one batch request');
        self::same(7, $controller->data['claims'][0]['shop_id'], 'batch shop association reaches the view');
    }

    private static function emptyBatchKeepsShopSelector(): void
    {
        [$api, $controller] = self::screen(['shops' => []]); $_GET = ['shop_id' => 'all']; $controller->index();
        self::same(['/consultant/shops', '/consultant/shops/material-complaints'], $api->endpoints, 'empty all scope keeps its selector and one batch request');
        self::same([], $controller->data['claims'], 'empty batch has an empty view model');
    }

    private static function batchTransportFailureKeepsShopSelector(): void
    {
        [$api, $controller] = self::screen([], false); $_GET = ['shop_id' => 'all']; $controller->index();
        self::same(['/consultant/shops', '/consultant/shops/material-complaints'], $api->endpoints, 'batch failure keeps selector lookup and does not fan out');
        self::same([], $controller->data['claims'], 'failed batch has a safe empty view model');
        self::same([], $controller->errors, 'a failed batch must preserve the controller error state');
    }

    private static function failureViewRendersAlertInsteadOfEmptyState(): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 3) . '/src/app/Views'), ['cache' => false]);
        $twig->addExtension(new AppExtension([]));
        $html = $twig->render('claim/index.twig', [
            'ROOT' => '', 'translations' => [], 'lang_code' => 'pl', 'current_user' => ['app' => 'ADMIN'],
            'shops' => [], 'claims' => [], 'selected_shop_id' => 'all', 'selected_status' => 'NEW',
            'errors' => ['offline'], 'active_nav' => 'claims',
        ]);

        if (!str_contains($html, 'offline') || !str_contains($html, 'alert-danger')) {
            throw new RuntimeException('A batch failure must render an error alert.');
        }
        if (str_contains($html, 'Brak reklamacji dla wybranych filtrów.')) {
            throw new RuntimeException('A batch failure must not render the normal empty state.');
        }
    }

    private static function allViewKeepsSelectorAndFullCards(): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 3) . '/src/app/Views'), ['cache' => false]);
        $twig->addExtension(new AppExtension([]));
        $html = $twig->render('claim/index.twig', [
            'ROOT' => '', 'translations' => [], 'lang_code' => 'pl', 'current_user' => ['app' => 'ADMIN'],
            'shops' => [['id' => 7, 'name' => 'Sklep A']], 'selected_shop_id' => 'all', 'selected_status' => 'NEW', 'errors' => [], 'active_nav' => 'claims',
            'claims' => [['id' => 9, 'complaint_key' => 'R-9', 'shop_name' => 'Sklep A', 'status' => 'NEW', 'material_name' => 'Płyta', 'description' => 'Uszkodzona']],
        ]);
        foreach (['name="shop_id"', 'Sklep A', 'R-9', 'Płyta', 'Uszkodzona'] as $expected) if (!str_contains($html, $expected)) throw new RuntimeException('all claims view misses ' . $expected);
    }

    private static function singleShopUsesOnlyRequiredRequests(): void
    {
        [$api, $controller] = self::screen([['id' => 7, 'name' => 'One']], true, [['id' => 9, 'status' => 'NEW']]); $_GET = ['shop_id' => '7']; $controller->index();
        self::same(['/consultant/shops', '/consultant/shops/material-complaints', '/shops/7/material-complaints'], $api->endpoints, 'specific shop loads global counts plus its own claims without fan-out');
        self::same(3, count($api->endpoints), 'specific shop has no per-shop fan-out for global counts');
    }

    private static function screen(array $shopsOrBatch, bool $success = true, array $singleClaims = []): array
    {
        $api = new ClaimControllerApi($shopsOrBatch, $success, $singleClaims);
        return [$api, new CapturingClaimController(new ClaimService(new ClaimRepository($api)),new ShopService(
    new ShopRepository($api),
    new ShopSalesRepository()
))];
    }
    private static function same(mixed $expected, mixed $actual, string $message): void { if ($expected !== $actual) throw new RuntimeException($message . ' expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)); }
}

final class CapturingClaimController extends ClaimController { public array $data = []; public function view(string $name, array $data = []): void { $this->data = $data; } }
final class ClaimControllerApi extends ApiClient
{
    public array $endpoints = [];
    public function __construct(private array $batch, private bool $success = true, private array $single = []) {}
    public function get(string $endpoint, bool $decode_json = true): array
    {
        $this->endpoints[] = $endpoint;
        if (!$this->success) return ['success' => false, 'description' => 'offline', 'code' => 0];
        if ($endpoint === '/consultant/shops') return ['success' => true, 'data' => $this->batch];
        if (str_starts_with($endpoint, '/consultant/shops/material-complaints')) return ['success' => true, 'data' => $this->batch];
        return ['success' => true, 'data' => $this->single];
    }
}
