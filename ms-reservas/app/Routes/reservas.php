<?php

use App\Controllers\MesasController;
use App\Controllers\ReservasController;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    // Todas las rutas requieren un token válido (Authorization: Bearer <token>)
    $app->group('', function (RouteCollectorProxy $group) {
        // Mesas
        $group->get('/mesas', [MesasController::class, 'index']);
        $group->get('/mesas/{id:[0-9]+}', [MesasController::class, 'show']);
        $group->post('/mesas', [MesasController::class, 'store']);
        $group->put('/mesas/{id:[0-9]+}', [MesasController::class, 'update']);
        $group->put('/mesas/{id:[0-9]+}/estado', [MesasController::class, 'cambiarEstado']);

        // Reservas
        $group->get('/reservas', [ReservasController::class, 'index']);
        $group->get('/reservas/{id:[0-9]+}', [ReservasController::class, 'show']);
        $group->post('/reservas', [ReservasController::class, 'store']);
        $group->put('/reservas/{id:[0-9]+}', [ReservasController::class, 'update']);
        $group->put('/reservas/{id:[0-9]+}/estado', [ReservasController::class, 'cambiarEstado']);
        $group->put('/reservas/{id:[0-9]+}/cancelar', [ReservasController::class, 'cancelar']);
    })->add(new AuthMiddleware());
};
