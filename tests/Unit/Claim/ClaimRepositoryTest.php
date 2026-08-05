<?php

namespace Tests\Unit\Claim;

use App\Consultant\app\Repositories\Claim\ClaimRepository;
use App\Consultant\core\Http\ApiClient;
use RuntimeException;

final class ClaimRepositoryTest
{
    public static function run(): void
    {
        self::testBuildsOneFilteredBatchRequest();
    }

    private static function testBuildsOneFilteredBatchRequest(): void
    {
        $apiClient = new RecordingApiClient([
            'shops' => [['shop_id' => 3, 'complaints' => []]],
        ]);
        $repository = new ClaimRepository($apiClient);

        $response = $repository->getClaimsForShops([3, 8], 'NEW', '2026-02-01', '2026-02-28');

        self::assertSame(1, $apiClient->calls, 'The batch endpoint must be requested exactly once.');
        self::assertSame(
            '/consultant/shops/material-complaints?shop_ids=3%2C8&status=NEW&from=2026-02-01&to=2026-02-28',
            $apiClient->endpoint,
            'The batch request must include all active filters.'
        );
        self::assertSame(['shops' => [['shop_id' => 3, 'complaints' => []]]], $response, 'The API batch payload must be returned unchanged.');
    }

    private static function assertSame(mixed $expected, mixed $actual, string $message): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . '.');
        }
    }
}

final class RecordingApiClient extends ApiClient
{
    public int $calls = 0;
    public string $endpoint = '';

    public function __construct(private array $response) {}

    public function get(string $endpoint, bool $decode_json = true): array
    {
        $this->calls++;
        $this->endpoint = $endpoint;

        return ['success' => true, 'data' => $this->response];
    }
}
