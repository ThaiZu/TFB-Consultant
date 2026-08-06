<?php
namespace App\Consultant\app\Repositories\Claim;

use App\Consultant\core\Http\ApiClient;

class ClaimRepository
{
    public function __construct(private ApiClient $apiClient) {}

    /**
     * Pobiera reklamacje sklepu ze wszystkich dostawcow.
     * Endpoint API nie filtruje po dostawcy, tylko po id_shop.
     */
    public function getClaimsForShop(int $shopId): array
    {
        $res = $this->apiClient->get("/shops/{$shopId}/material-complaints");
        return ($res['success'] && isset($res['data'])) ? $res['data'] : [];
    }

    public function getClaimsForShops(array $shopIds = [], ?string $status = null, ?string $from = null, ?string $to = null): array
    {
        $query = array_filter([
            'shop_ids' => $shopIds === [] ? null : implode(',', array_map('intval', $shopIds)),
            'status' => $status,
            'from' => $from,
            'to' => $to,
        ], static fn ($value) => $value !== null && $value !== '');
        $res = $this->apiClient->get('/consultant/shops/material-complaints?' . http_build_query($query));
        if ($res['success'] && isset($res['data'])) {
            return $res['data'];
        }

        return [
            'shops' => [],
            'error' => $res['description'] ?? 'Nie udało się pobrać reklamacji.',
            'code' => $res['code'] ?? 0,
        ];
    }

    public function getAttachmentPreviewUrl(int $attachmentId): ?string
    {
        $res = $this->apiClient->get("/attachments/{$attachmentId}/presigned-url");
        if (!$res['success'] || empty($res['data']['url'])) {
            return null;
        }

        return $res['data']['url'];
    }
}
