<?php
namespace Tests\Unit\Pnl;

use App\Consultant\app\Http\Controllers\Dashboard\DashboardController;
use App\Consultant\app\Repositories\Pnl\MonthlyPnlRepository;
use App\Consultant\app\Services\Pnl\MonthlyPnlService;
use App\Consultant\core\Http\ApiClient;
use RuntimeException;

final class MonthlyPnlIntegrationTest
{
    public static function run(): void { self::multiShop(); self::selectedShopUsesBatchAndFiltersLocally(); self::singleWithNulls(); self::emptyResponse(); self::forbidden(); self::transportFailure(); self::invalid(); }
    private static function multiShop(): void { [$api, $controller] = self::screen(['shops'=>[['shop_id'=>1,'months'=>[]],['shop_id'=>2,'months'=>[]]]]); $controller->monthlyPnl(); self::same(1, $api->calls, 'multi-shop: exactly one request'); self::same('/consultant/shops/pnl/monthly?from=2026-07&to=2026-07', $api->endpoint, 'multi-shop: batch endpoint'); self::notShops($api); self::same(2, count($controller->viewData['data']['shops']), 'view receives batch shops'); }
    private static function selectedShopUsesBatchAndFiltersLocally(): void { [$api, $controller] = self::screen(['shops'=>[['shop_id'=>1,'months'=>[]],['shop_id'=>2,'months'=>[]]]]); $_GET['shop_id'] = '2'; $controller->monthlyPnl(); self::same(1, $api->calls, 'selected shop: exactly one batch request'); self::same('/consultant/shops/pnl/monthly?from=2026-07&to=2026-07', $api->endpoint, 'selected shop: no per-shop request'); self::same([['shop_id'=>2,'months'=>[]]], $controller->viewData['data']['shops'], 'selected shop: view only receives the chosen shop'); self::notShops($api); }
    private static function singleWithNulls(): void { [$api, $controller] = self::screen(['shops'=>[['shop_id'=>1,'months'=>[['month'=>'2026-07','turnover'=>null]]]]]); $controller->monthlyPnl(); self::same(1, $api->calls, 'single-shop: exactly one request'); self::same(null, $controller->viewData['data']['shops'][0]['months'][0]['turnover'], 'null must reach view'); self::notShops($api); }
    private static function emptyResponse(): void { [$api, $controller] = self::screen([]); $controller->monthlyPnl(); self::same(1, $api->calls, 'empty response: exactly one request'); self::same([], $controller->viewData['data']['shops'], 'empty response has safe shops list'); self::notShops($api); }
    private static function transportFailure(): void { [$api, $controller] = self::screen([], false); $controller->monthlyPnl(); self::same(1, $api->calls, 'transport failure: no retry/fan-out'); if (empty($controller->viewData['data']['error'])) throw new RuntimeException('transport error must reach view'); self::notShops($api); }
    private static function forbidden(): void { [$api, $controller] = self::screen([], false, 403, 'Brak dostępu do miesięcznego P&L.'); $controller->monthlyPnl(); self::same(1, $api->calls, '403: exactly one request'); self::same([], $controller->viewData['data']['shops'], '403 must not render partial P&L data'); self::same('Brak dostępu do miesięcznego P&L.', $controller->viewData['data']['error'], '403 error reaches the view'); self::notShops($api); }
    private static function invalid(): void { [$api, $controller] = self::screen([]); $_GET = ['from'=>'x','to'=>'2026-07']; $controller->monthlyPnl(); self::same(0, $api->calls, 'invalid range avoids request'); if (empty($controller->viewData['data']['error'])) throw new RuntimeException('invalid range error'); }
    private static function screen(array $data, bool $success = true, int $code = 0, string $description = 'offline'): array { $_GET = ['from'=>'2026-07','to'=>'2026-07']; $api = new PnlApi($data, $success, $code, $description); $service = new MonthlyPnlService(new MonthlyPnlRepository($api)); return [$api, new CapturingDashboardController($service)]; }
    private static function notShops(PnlApi $api): void { if (str_contains($api->endpoint, '/consultant/shops?')) throw new RuntimeException('dashboard must never request /consultant/shops'); }
    private static function same(mixed $a, mixed $b, string $m): void { if ($a !== $b) throw new RuntimeException($m); }
}
final class CapturingDashboardController extends DashboardController { public array $viewData = []; public function __construct(MonthlyPnlService $service) { parent::__construct(new StubDashboardService(), new StubNetworkShortfallService(), new StubParamService(), $service); } public function view(string $name, array $data = []): void { $this->viewData = $data; } }
final class StubDashboardService extends \App\Consultant\app\Services\Dashboard\DashboardService { public function __construct() {} }
final class StubNetworkShortfallService extends \App\Consultant\app\Services\Checklist\NetworkShortfallService { public function __construct() {} }
final class StubParamService extends \App\Consultant\app\Services\Param\ParamService { public function __construct() {} }
final class PnlApi extends ApiClient { public int $calls = 0; public string $endpoint = ''; public function __construct(private array $data, private bool $success = true, private int $code = 0, private string $description = 'offline') {} public function get(string $endpoint, bool $decode_json = true): array { $this->calls++; $this->endpoint = $endpoint; return $this->success ? ['success'=>true, 'data'=>$this->data] : ['success'=>false, 'description'=>$this->description, 'code'=>$this->code]; } }
