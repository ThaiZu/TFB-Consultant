<?php

use App\Consultant\app\Http\Controllers\Visit\VisitController;
use FastRoute\RouteCollector;

return function (RouteCollector $r): void {
    foreach ([
        ['GET', '/visits', 'index'],
        ['POST', '/visits', 'create'],
        ['GET', '/visits/{id:\d+}', 'details'],
        ['POST', '/visits/{id:\d+}/{action:start|complete|cancel}', 'transition'],
        ['POST', '/visits/{id:\d+}/tasks/{taskId:\d+}', 'answer'],
    ] as [$verb, $path, $method]) {
        $r->addRoute($verb, $path, ['controller' => VisitController::class, 'method' => $method]);
    }
};
