<?php
namespace App\Consultant\app\Services\Claim;

use App\Consultant\app\Repositories\Claim\ClaimRepository;

class ClaimService
{
    public function __construct(private ClaimRepository $claimRepository) {}

    public function getClaimsForShop(?int $shopId): array
    {
        if (!$shopId) {
            return [];
        }

        return $this->claimRepository->getClaimsForShop($shopId);
    }

    /**
     * Maps the API batch response ({@see ClaimRepository::getClaimsForShops})
     * to the flat claim list consumed by the current view.
     */
    public function getClaimsForAllShops(
        array $shops,
        ?string $status = null,
        ?string $from = null,
        ?string $to = null
    ): array
    {
        $claims = [];
        $shopNames = [];

        foreach ($shops as $shop) {
            $shopId = (int)($shop['id'] ?? 0);
            if ($shopId <= 0) {
                continue;
            }

            $shopNames[$shopId] = $shop['representative_name'] ?? $shop['name'] ?? 'Sklep';
        }

        $batch = $this->claimRepository->getClaimsForShops(array_keys($shopNames), $status, $from, $to);
        foreach ($batch['shops'] ?? [] as $shopClaims) {
            $shopId = (int)($shopClaims['shop_id'] ?? 0);
            if ($shopId <= 0) {
                continue;
            }

            $shopName = $shopNames[$shopId] ?? 'Sklep';
            foreach ($shopClaims['complaints'] ?? [] as $claim) {
                // The batch envelope is the authoritative shop association.
                // Keep id_shop from the API intact, but expose the view field
                // from shops[*].shop_id as required by the all-shops view.
                $claim['shop_id'] = $shopId;
                $claim['shop_name'] = $shopName;
                $claims[] = $claim;
            }
        }

        usort($claims, function (array $a, array $b): int {
            return strcmp((string)($b['reported_at'] ?? ''), (string)($a['reported_at'] ?? ''));
        });

        return $claims;
    }

    public function filterByStatus(array $claims, string $status): array
    {
        if ($status === 'ALL') {
            return $claims;
        }

        return array_values(array_filter($claims, function (array $claim) use ($status): bool {
            return ($claim['status'] ?? '') === $status;
        }));
    }

    public function getAttachmentPreviewUrl(int $attachmentId): ?string
    {
        return $this->claimRepository->getAttachmentPreviewUrl($attachmentId);
    }
}
