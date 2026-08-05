<?php

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/Unit/Claim/ClaimServiceTest.php';
require __DIR__ . '/Unit/Claim/ClaimRepositoryTest.php';

try {
    \Tests\Unit\Claim\ClaimServiceTest::run();
    \Tests\Unit\Claim\ClaimRepositoryTest::run();
    fwrite(STDOUT, "ClaimServiceTest: PASS\n");
    fwrite(STDOUT, "ClaimRepositoryTest: PASS\n");
} catch (Throwable $exception) {
    fwrite(STDERR, "ClaimServiceTest: FAIL: {$exception->getMessage()}\n");
    exit(1);
}
