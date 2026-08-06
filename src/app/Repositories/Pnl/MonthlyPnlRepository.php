<?php
namespace App\Consultant\app\Repositories\Pnl;

use App\Consultant\core\Http\ApiClient;

class MonthlyPnlRepository
{
    public function __construct(private ApiClient $apiClient) {}

    public function getForScope(string $from, string $to): array
    {
        $res = $this->apiClient->get('/consultant/shops/pnl/monthly?' . http_build_query([
            'from' => $from,
            'to' => $to,
        ]));
        if ($res['success'] ?? false) {
            if (!is_array($res['data'] ?? null)) return ['from' => $from, 'to' => $to, 'shops' => []];
            return array_replace(['from' => $from, 'to' => $to, 'shops' => []], $res['data']);
        }
        return ['from' => $from, 'to' => $to, 'shops' => [], 'error' => $res['description'] ?? 'Nie udało się pobrać miesięcznego P&L.', 'code' => $res['code'] ?? 0];
    }
}
