<?php
namespace App\Consultant\app\Repositories\Claim;

use App\Consultant\core\Http\ApiClient;

class ClaimRepository
{
    public function __construct(private ApiClient $apiClient) {}

    public function getClaimsForShop(int $shopId): array
    {
        $res = $this->apiClient->get("/shops/{$shopId}/material-complaints");
        return ($res['success'] && isset($res['data'])) ? $res['data'] : [];
    }

    /**
     * Batch endpoint added by the newer consultant/API integration.
     *
     * @param int[] $shopIds Empty means all shops in current consultant scope.
     */
    public function getClaimsForShops(
        array $shopIds = [],
        ?string $status = null,
        ?string $from = null,
        ?string $to = null
    ): array {
        $query = array_filter([
            'shop_ids' => $shopIds === [] ? null : implode(',', array_map('intval', $shopIds)),
            'status' => $status,
            'from' => $from,
            'to' => $to,
        ], static fn ($value) => $value !== null && $value !== '');

        $endpoint = '/consultant/shops/material-complaints';
        if ($query !== []) {
            $endpoint .= '?' . http_build_query($query);
        }

        $res = $this->apiClient->get($endpoint);
        if ($res['success'] && isset($res['data']) && is_array($res['data'])) {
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
