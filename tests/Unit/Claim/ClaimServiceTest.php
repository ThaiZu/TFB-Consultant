<?php

namespace Tests\Unit\Claim;

use App\Consultant\app\Repositories\Claim\ClaimRepository;
use App\Consultant\app\Services\Claim\ClaimService;
use RuntimeException;

final class ClaimServiceTest
{
    public static function run(): void
    {
        self::testAllShopsUsesOneBatchCallMapsFiltersAndSorts();
        self::testAllShopsHandlesAnEmptyBatchResponse();
    }

    private static function testAllShopsUsesOneBatchCallMapsFiltersAndSorts(): void
    {
        $repository = new SpyClaimRepository([
            'shops' => [
                [
                    'shop_id' => 8,
                    'complaints' => [[
                        'id' => 80,
                        'reported_at' => '2026-02-10 09:00:00',
                        'status' => 'NEW',
                    ]],
                ],
                [
                    'shop_id' => 3,
                    'complaints' => [[
                        'id' => 30,
                        'id_shop' => 3,
                        'reported_at' => '2026-02-11 09:00:00',
                        'status' => 'NEW',
                    ]],
                ],
            ],
        ]);

        $claims = (new ClaimService($repository))->getClaimsForAllShops('NEW', '2026-02-01', '2026-02-28');

        self::assertSame(1, $repository->batchCalls, 'Batch endpoint must be called exactly once.');
        self::assertSame(0, $repository->singleCalls, 'Single-shop endpoint must not be called for all shops.');
        self::assertSame([[], 'NEW', '2026-02-01', '2026-02-28'], $repository->batchArguments, 'The batch endpoint must derive the authorised scope.');
        self::assertSame([30, 80], array_column($claims, 'id'), 'Claims must be sorted by reported_at descending.');
        self::assertSame(3, $claims[0]['shop_id'], 'The view model must retain the shop id.');
        self::assertSame('Sklep #3', $claims[0]['shop_name'], 'The view model must provide a safe batch-only shop label.');
        self::assertSame(8, $claims[1]['shop_id'], 'Batch shop_id must be mapped when a complaint omits id_shop.');
        self::assertSame('Sklep #8', $claims[1]['shop_name'], 'The batch-only view must not require a shop lookup.');
    }

    private static function testAllShopsHandlesAnEmptyBatchResponse(): void
    {
        $repository = new SpyClaimRepository(['shops' => []]);

        $claims = (new ClaimService($repository))->getClaimsForAllShops();

        self::assertSame([], $claims, 'An empty batch response must produce an empty view model.');
        self::assertSame(1, $repository->batchCalls, 'Empty responses still use one batch call.');
        self::assertSame(0, $repository->singleCalls, 'Empty responses must not fall back to single-shop calls.');
    }

    private static function assertSame(mixed $expected, mixed $actual, string $message): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . '.');
        }
    }
}

final class SpyClaimRepository extends ClaimRepository
{
    public int $batchCalls = 0;
    public int $singleCalls = 0;
    public array $batchArguments = [];

    public function __construct(private array $batchResponse) {}

    public function getClaimsForShop(int $shopId): array
    {
        $this->singleCalls++;
        return [];
    }

    public function getClaimsForShops(array $shopIds = [], ?string $status = null, ?string $from = null, ?string $to = null): array
    {
        $this->batchCalls++;
        $this->batchArguments = [$shopIds, $status, $from, $to];
        return $this->batchResponse;
    }
}
