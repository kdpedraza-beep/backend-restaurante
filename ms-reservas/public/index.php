<?php

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

// Zona horaria de Colombia: las validaciones de fecha y hora pasada dependen de ella
date_default_timezone_set('America/Bogota');

// Evita que avisos de PHP se mezclen con el JSON de respuesta
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
ini_set('display_errors', '0');

require __DIR__ . '/../vendor/autoload.php';

$cargarEnv = require __DIR__ . '/../app/Config/env.php';
$cargarEnv(__DIR__ . '/../.env');

require __DIR__ . '/../app/Config/database.php';

$app = AppFactory::create();

$app->addRoutingMiddleware();
$app->addBodyParsingMiddleware();

// Errores no controlados -> respuesta JSON (y el detalle real queda en la terminal del servidor)
$errorMiddleware = $app->addErrorMiddleware(false, true, true);
$errorMiddleware->setDefaultErrorHandler(function (Request $request, Throwable $e) use ($app): Response {
    error_log(get_class($e) . ': ' . $e->getMessage());
    $status = $e instanceof \Slim\Exception\HttpException ? $e->getCode() : 500;
    $mensaje = $status === 500 ? 'Error interno del servidor' : $e->getMessage();
    return \App\Controllers\Respuesta::json($app->getResponseFactory()->createResponse(), false, $mensaje, null, $status);
});

// CORS (se agrega al final para que envuelva también las respuestas de error)
$cors = require __DIR__ . '/../app/Config/cors.php';
$cors($app);

$app->get('/', function (Request $request, Response $response) {
    return \App\Controllers\Respuesta::json($response, true, 'ms-reservas en funcionamiento');
});

$rutasReservas = require __DIR__ . '/../app/Routes/reservas.php';
$rutasReservas($app);

$app->run();
