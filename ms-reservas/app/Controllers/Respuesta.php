<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;

/**
 * Ayudante para devolver siempre el mismo formato JSON:
 * { "success": bool, "message": string, "data": ... }
 */
class Respuesta
{
    public static function json(Response $response, bool $success, string $message, mixed $data = null, int $status = 200): Response
    {
        $payload = ['success' => $success, 'message' => $message];
        if ($data !== null) {
            $payload['data'] = $data;
        }

        $response->getBody()->write(json_encode($payload, JSON_UNESCAPED_UNICODE));
        return $response
            ->withStatus($status)
            ->withHeader('Content-Type', 'application/json');
    }
}
