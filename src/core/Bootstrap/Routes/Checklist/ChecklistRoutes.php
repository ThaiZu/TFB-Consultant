<?php

use App\Consultant\app\Http\Controllers\Checklist\ChecklistController;
use FastRoute\RouteCollector;

return function (RouteCollector $r) {

    $r->addRoute('GET', '/checklists', [
        'controller' => ChecklistController::class,
        'method'     => 'index',
    ]);

    $r->addRoute('GET', '/checklists/tasks', [
        'controller' => ChecklistController::class,
        'method'     => 'networkTasks',
    ]);

    $r->addRoute('GET', '/checklists/review', [
        'controller' => ChecklistController::class,
        'method'     => 'reviewStack',
    ]);

    $r->addRoute('GET', '/checklists/shops/{shopId:\d+}/tasks', [
        'controller' => ChecklistController::class,
        'method'     => 'shopTasks',
    ]);

    $r->addRoute('POST', '/checklists/reviews', [
        'controller' => ChecklistController::class,
        'method'     => 'submitReview',
    ]);

    // Existing local Owner-validation flow.
    $r->addRoute('POST', '/checklists/reviews/validate', [
        'controller' => ChecklistController::class,
        'method'     => 'validateReview',
    ]);

    // New API-backed validation flow introduced by the latest integration.
    $r->addRoute('POST', '/checklists/shops/{shopId:\d+}/reviews/{reviewId:\d+}/validate', [
        'controller' => ChecklistController::class,
        'method'     => 'validateReviewApi',
    ]);
};
