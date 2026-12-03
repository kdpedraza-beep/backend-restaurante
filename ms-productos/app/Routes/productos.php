<?php

use App\Controllers\CategoriasController;
use App\Controllers\ProductosController;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    // Todas las rutas requieren un token válido (Authorization: Bearer <token>)
    $app->group('', function (RouteCollectorProxy $group) {
        $group->get('/categorias', [CategoriasController::class, 'index']);

        $group->get('/productos', [ProductosController::class, 'index']);
        $group->get('/productos/{id:[0-9]+}', [ProductosController::class, 'show']);
        $group->post('/productos', [ProductosController::class, 'store']);
        $group->put('/productos/{id:[0-9]+}', [ProductosController::class, 'update']);
        $group->delete('/productos/{id:[0-9]+}', [ProductosController::class, 'destroy']);
    })->add(new AuthMiddleware());
};
