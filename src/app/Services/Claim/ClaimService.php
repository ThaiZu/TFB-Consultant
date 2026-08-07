<?php
namespace App\Consultant\app\Services\Claim;

use App\Consultant\app\Repositories\Claim\ClaimRepository;

class ClaimService
{
    public const STATUSES = ['NEW', 'IN_REVIEW', 'ACCEPTED', 'REJECTED'];

    public function __construct(private ClaimRepository $claimRepository) {}

    public function countByStatus(array $claims): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach ($claims as $claim) {
            $status = strtoupper((string)($claim['status'] ?? 'NEW'));
            $counts[$status] = ($counts[$status] ?? 0) + 1;
        }

        return $counts;
    }

    public function getClaimsForShop(?int $shopId): array
    {
        if (!$shopId) {
            return [];
        }

        return $this->claimRepository->getClaimsForShop($shopId);
    }

    /**
     * Flat claim list used by the current network view, sourced from the
     * newer batch endpoint rather than N sequential shop calls.
     */
public function getClaimsForAllShops(
    ?string $status = null,
    ?string $from = null,
    ?string $to = null
): array {
    $claims = [];

    // Nowy batch endpoint sam operuje na aktualnym scope konsultanta.
    // Pusta lista shop_ids oznacza wszystkie dostępne sklepy.
    $batch = $this->claimRepository->getClaimsForShops(
        [],
        $status,
        $from,
        $to
    );

    foreach ($batch['shops'] ?? [] as $shopClaims) {
        $shopId = (int)($shopClaims['shop_id'] ?? 0);

        if ($shopId <= 0) {
            continue;
        }

        $shopName = $shopClaims['shop_name'] ?? ('Sklep #' . $shopId);

        foreach ($shopClaims['complaints'] ?? [] as $claim) {
            if (!is_array($claim)) {
                continue;
            }

            $claim['shop_id'] = $shopId;
            $claim['shop_name'] = $shopName;
            $claims[] = $claim;
        }
    }
usort($claims, static function (array $a, array $b): int {
    $aReportedAt = strtotime((string)($a['reported_at'] ?? '')) ?: 0;
    $bReportedAt = strtotime((string)($b['reported_at'] ?? '')) ?: 0;

    return $bReportedAt <=> $aReportedAt;
});

    return $claims;
}
    public function filterByStatus(array $claims, string $status): array
    {
        if ($status === '' || strtoupper($status) === 'ALL') {
            return $claims;
        }

        $status = strtoupper($status);
        return array_values(array_filter(
            $claims,
            static fn (array $claim): bool => strtoupper((string)($claim['status'] ?? '')) === $status
        ));
    }

    public function getAttachmentPreviewUrl(int $attachmentId): ?string
    {
        return $this->claimRepository->getAttachmentPreviewUrl($attachmentId);
    }
}
