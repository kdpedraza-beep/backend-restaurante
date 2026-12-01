<?php

namespace App\Controllers;

use App\Models\Usuario;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthController
{
    /**
     * POST /auth/login
     * Body JSON: { "usuario": "admin", "contrasena": "admin123" }
     * El campo "usuario" acepta el nombre de usuario o el correo.
     */
    public function login(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody() ?? [];
        $identificador = trim($data['usuario'] ?? $data['correo'] ?? '');
        $contrasena = $data['contrasena'] ?? '';

        if ($identificador === '' || $contrasena === '') {
            return Respuesta::json($response, false, 'Usuario y contraseña son obligatorios', null, 400);
        }

        $usuario = Usuario::where('usuario', $identificador)
            ->orWhere('correo', $identificador)
            ->first();

        // Mismo mensaje para usuario inexistente o contraseña errónea
        if (!$usuario || !hash_equals((string) $usuario->contrasena, (string) $contrasena)) {
            return Respuesta::json($response, false, 'Credenciales incorrectas', null, 401);
        }

        if ($usuario->estado !== 'activo') {
            return Respuesta::json($response, false, 'El usuario se encuentra inactivo', null, 403);
        }

        // Token simple: cadena aleatoria guardada en la base de datos
        $token = bin2hex(random_bytes(32));
        $usuario->token = $token;
        $usuario->sesion_activa = true;
        $usuario->save();

        return Respuesta::json($response, true, 'Inicio de sesión exitoso', [
            'token'   => $token,
            'usuario' => $usuario->toArray(),
        ]);
    }

    /**
     * POST /auth/logout   (requiere Authorization: Bearer <token>)
     */
    public function logout(Request $request, Response $response): Response
    {
        /** @var Usuario $usuario */
        $usuario = $request->getAttribute('usuario');

        $usuario->token = null;
        $usuario->sesion_activa = false;
        $usuario->save();

        return Respuesta::json($response, true, 'Sesión cerrada correctamente');
    }

    /**
     * GET /auth/validar   (requiere Authorization: Bearer <token>)
     * Sirve para que el frontend compruebe que su token sigue vigente.
     */
    public function validar(Request $request, Response $response): Response
    {
        /** @var Usuario $usuario */
        $usuario = $request->getAttribute('usuario');

        return Respuesta::json($response, true, 'Sesión válida', [
            'usuario' => $usuario->toArray(),
        ]);
    }
}
