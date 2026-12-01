<?php

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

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

// Errores no controlados -> respuesta JSON
$errorMiddleware = $app->addErrorMiddleware(false, true, true);
$errorMiddleware->setDefaultErrorHandler(function (Request $request, Throwable $e) use ($app): Response {
    $status = $e instanceof \Slim\Exception\HttpException ? $e->getCode() : 500;
    $mensaje = $status === 500 ? 'Error interno del servidor' : $e->getMessage();
    return \App\Controllers\Respuesta::json($app->getResponseFactory()->createResponse(), false, $mensaje, null, $status);
});

// CORS (se agrega al final para que envuelva también las respuestas de error)
$cors = require __DIR__ . '/../app/Config/cors.php';
$cors($app);

$app->get('/', function (Request $request, Response $response) {
    return \App\Controllers\Respuesta::json($response, true, 'ms-auth en funcionamiento');
});

$rutasAuth = require __DIR__ . '/../app/Routes/auth.php';
$rutasAuth($app);

$app->run();
