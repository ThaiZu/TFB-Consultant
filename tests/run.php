<?php

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/Unit/Claim/ClaimServiceTest.php';
require __DIR__ . '/Unit/Claim/ClaimRepositoryTest.php';
require __DIR__ . '/Unit/Claim/ClaimControllerIntegrationTest.php';
require __DIR__ . '/Unit/Checklist/ChecklistIntegrationTest.php';
require __DIR__ . '/Unit/Pnl/MonthlyPnlIntegrationTest.php';
require __DIR__ . '/Unit/Pnl/ShopListPnlIntegrationTest.php';
require __DIR__ . '/Unit/Http/ApiClientCacheTest.php';
require __DIR__ . '/Unit/Db/SchemaProvisioningTest.php';
require __DIR__ . '/Unit/Pwa/ServiceWorkerCacheTest.php';
require __DIR__ . '/Unit/System/SystemRoutePermissionTest.php';

require __DIR__ . '/Unit/Visit/VisitTest.php';
require __DIR__ . '/Unit/Visit/TaskAnswerTest.php';
try {
    \Tests\Unit\Visit\VisitTest::run();
    \Tests\Unit\Visit\TaskAnswerTest::run();
    \Tests\Unit\Claim\ClaimServiceTest::run();
    \Tests\Unit\Claim\ClaimRepositoryTest::run();
    \Tests\Unit\Claim\ClaimControllerIntegrationTest::run();
    \Tests\Unit\Checklist\ChecklistIntegrationTest::run();
    \Tests\Unit\Pnl\MonthlyPnlIntegrationTest::run();
    \Tests\Unit\Pnl\ShopListPnlIntegrationTest::run();
    \Tests\Unit\Http\ApiClientCacheTest::run();
    \Tests\Unit\Db\SchemaProvisioningTest::run();
    \Tests\Unit\Pwa\ServiceWorkerCacheTest::run();
    \Tests\Unit\System\SystemRoutePermissionTest::run();
    fwrite(STDOUT, "VisitTest: PASS\n");
    fwrite(STDOUT, "TaskAnswerTest: PASS\n");
    fwrite(STDOUT, "ClaimServiceTest: PASS\n");
    fwrite(STDOUT, "ClaimRepositoryTest: PASS\n");
    fwrite(STDOUT, "ClaimControllerIntegrationTest: PASS\n");
    fwrite(STDOUT, "ChecklistIntegrationTest: PASS\n");
    fwrite(STDOUT, "MonthlyPnlIntegrationTest: PASS\n");
    fwrite(STDOUT, "ShopListPnlIntegrationTest: PASS\n");
    fwrite(STDOUT, "ApiClientCacheTest: PASS\n");
    fwrite(STDOUT, "SchemaProvisioningTest: PASS\n");
    fwrite(STDOUT, "ServiceWorkerCacheTest: PASS\n");
    fwrite(STDOUT, "SystemRoutePermissionTest: PASS\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "ClaimServiceTest: FAIL: {$exception->getMessage()}\n");
    exit(1);
}
