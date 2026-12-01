<?php

use App\Controllers\AuthController;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    $app->group('/auth', function (RouteCollectorProxy $group) {
        // Pública
        $group->post('/login', [AuthController::class, 'login']);

        // Protegidas (requieren token válido)
        $group->post('/logout', [AuthController::class, 'logout'])->add(new AuthMiddleware());
        $group->get('/validar', [AuthController::class, 'validar'])->add(new AuthMiddleware());
    });
};
