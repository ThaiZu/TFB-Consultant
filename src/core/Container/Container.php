<?php

use App\Consultant\core\Http\ApiClient;
use App\Consultant\core\Http\HttpCacheStoreInterface;
use App\Consultant\core\Http\SessionHttpCacheStore;
use DI\ContainerBuilder;
use function DI\autowire;

require_once __DIR__ . '/../../../vendor/autoload.php';

$containerBuilder = new ContainerBuilder();

$containerBuilder->addDefinitions([
    HttpCacheStoreInterface::class => autowire(SessionHttpCacheStore::class),
    ApiClient::class => autowire()->constructorParameter('baseUrl', API_BASE_URL),
]);

return $containerBuilder->build();

