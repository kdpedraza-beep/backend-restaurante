<?php

namespace App\Controllers;

use App\Models\Categoria;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class CategoriasController
{
    /**
     * GET /categorias
     */
    public function index(Request $request, Response $response): Response
    {
        $categorias = Categoria::orderBy('id')->get();

        return Respuesta::json($response, true, 'Listado de categorías', $categorias->toArray());
    }
}
