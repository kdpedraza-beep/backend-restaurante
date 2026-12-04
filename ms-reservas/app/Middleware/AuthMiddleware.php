<?php

namespace App\Middleware;

use App\Controllers\Respuesta;
use App\Models\Usuario;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\Psr7\Response as SlimResponse;

/**
 * Valida que la petición traiga un token existente y con sesión activa.
 * Espera el encabezado:  Authorization: Bearer <token>
 */
class AuthMiddleware implements MiddlewareInterface
{
    public function process(Request $request, Handler $handler): Response
    {
        $header = $request->getHeaderLine('Authorization');

        if (!preg_match('/^Bearer\s+(\S+)$/i', $header, $m)) {
            return Respuesta::json(new SlimResponse(), false, 'Token no proporcionado', null, 401);
        }

        $usuario = Usuario::where('token', $m[1])
            ->where('sesion_activa', true)
            ->where('estado', 'activo')
            ->first();

        if (!$usuario) {
            return Respuesta::json(new SlimResponse(), false, 'Token inválido o sesión inactiva', null, 401);
        }

        return $handler->handle($request->withAttribute('usuario', $usuario));
    }
}
