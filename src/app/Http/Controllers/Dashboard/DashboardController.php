<?php
namespace App\Consultant\app\Http\Controllers\Dashboard;

use App\Consultant\app\Http\Controllers\Controller;
use App\Consultant\app\Services\Pnl\MonthlyPnlService;
use App\Consultant\core\Support\Route;

class DashboardController extends Controller
{
    public function __construct(private MonthlyPnlService $monthlyPnlService) {}

    #[Route('GET', '/dashboard')]
    public function index(): void
    {
        $date = $_GET['date'] ?? date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('Y-m-d');
        }

        $this->view('dashboard/dashboard', [
            'date'       => $date,
            'active_nav' => 'dashboard',
        ]);
    }

    public function monthlyPnl(): void
    {
        $from = (string)($_GET['from'] ?? date('Y-m'));
        $to = (string)($_GET['to'] ?? $from);
        $data = $this->monthlyPnlService->getForCurrentScope($from, $to);

        if (!empty($data['error'])) {
            $this->errors[] = $data['error'];
        }

        $shopId = filter_var($_GET['shop_id'] ?? null, FILTER_VALIDATE_INT);
        if ($shopId) {
            $data['shops'] = array_values(array_filter(
                $data['shops'] ?? [],
                static fn (array $shop): bool => (int)($shop['shop_id'] ?? 0) === $shopId
            ));
        }

        $this->view('dashboard/monthly_pnl', [
            'data' => $data,
            'from' => $from,
            'to' => $to,
            'selected_shop_id' => $shopId ?: null,
            'active_nav' => 'dashboard',
        ]);
    }
}

