<?php

use App\Controllers\PedidosController;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    // Todas las rutas requieren un token válido (Authorization: Bearer <token>)
    $app->group('', function (RouteCollectorProxy $group) {
        $group->get('/pedidos', [PedidosController::class, 'index']);
        $group->get('/pedidos/{id:[0-9]+}', [PedidosController::class, 'show']);
        $group->post('/pedidos', [PedidosController::class, 'store']);
        $group->put('/pedidos/{id:[0-9]+}/estado', [PedidosController::class, 'cambiarEstado']);

        // Productos dentro de un pedido
        $group->post('/pedidos/{id:[0-9]+}/productos', [PedidosController::class, 'agregarProductos']);
        $group->put('/pedidos/{id:[0-9]+}/productos/{detalle:[0-9]+}', [PedidosController::class, 'modificarCantidad']);
        $group->delete('/pedidos/{id:[0-9]+}/productos/{detalle:[0-9]+}', [PedidosController::class, 'quitarProducto']);
    })->add(new AuthMiddleware());
};
