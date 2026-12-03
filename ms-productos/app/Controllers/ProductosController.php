<?php

namespace App\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ProductosController
{
    /**
     * GET /productos
     * Filtros opcionales (query string):
     *   ?categoria_id=3        -> por id de categoría
     *   ?categoria=Bebidas     -> por nombre de categoría
     *   ?disponible=1          -> solo disponibles (0 = no disponibles)
     */
    public function index(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $query = Producto::with('categoria');

        if (!empty($params['categoria_id'])) {
            $query->where('categoria_id', (int) $params['categoria_id']);
        }

        if (!empty($params['categoria'])) {
            $nombre = $params['categoria'];
            $query->whereHas('categoria', fn($q) => $q->where('nombre', $nombre));
        }

        if (isset($params['disponible'])) {
            $disponible = filter_var($params['disponible'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($disponible !== null) {
                $query->where('disponible', $disponible);
            }
        }

        $productos = $query->orderBy('nombre')->get();

        return Respuesta::json($response, true, 'Listado de productos', $productos->toArray());
    }

    /**
     * GET /productos/{id}
     */
    public function show(Request $request, Response $response, array $args): Response
    {
        $producto = Producto::with('categoria')->find($args['id']);

        if (!$producto) {
            return Respuesta::json($response, false, 'Producto no encontrado', null, 404);
        }

        return Respuesta::json($response, true, 'Producto encontrado', $producto->toArray());
    }

    /**
     * POST /productos
     * Body JSON: { "nombre", "descripcion"?, "precio", "categoria_id", "disponible"? }
     */
    public function store(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody() ?? [];

        $valores = [
            'nombre'       => trim((string) ($data['nombre'] ?? '')),
            'descripcion'  => isset($data['descripcion']) ? trim((string) $data['descripcion']) : null,
            'precio'       => $data['precio'] ?? null,
            'categoria_id' => $data['categoria_id'] ?? null,
            'disponible'   => array_key_exists('disponible', $data)
                ? filter_var($data['disponible'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
                : true,
        ];

        $errores = $this->validar($valores, null);
        if ($errores) {
            return Respuesta::json($response, false, 'Datos inválidos', ['errores' => $errores], 422);
        }

        $producto = Producto::create($valores);
        $producto->load('categoria');

        return Respuesta::json($response, true, 'Producto creado correctamente', $producto->toArray(), 201);
    }

    /**
     * PUT /productos/{id}
     * Solo se modifican los campos enviados; los demás conservan su valor.
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        $producto = Producto::find($args['id']);

        if (!$producto) {
            return Respuesta::json($response, false, 'Producto no encontrado', null, 404);
        }

        $data = $request->getParsedBody() ?? [];

        $valores = [
            'nombre'       => array_key_exists('nombre', $data) ? trim((string) $data['nombre']) : $producto->nombre,
            'descripcion'  => array_key_exists('descripcion', $data) ? trim((string) $data['descripcion']) : $producto->descripcion,
            'precio'       => array_key_exists('precio', $data) ? $data['precio'] : $producto->precio,
            'categoria_id' => array_key_exists('categoria_id', $data) ? $data['categoria_id'] : $producto->categoria_id,
            'disponible'   => array_key_exists('disponible', $data)
                ? filter_var($data['disponible'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
                : $producto->disponible,
        ];

        $errores = $this->validar($valores, (int) $producto->id);
        if ($errores) {
            return Respuesta::json($response, false, 'Datos inválidos', ['errores' => $errores], 422);
        }

        $producto->update($valores);
        $producto->load('categoria');

        return Respuesta::json($response, true, 'Producto actualizado correctamente', $producto->toArray());
    }

    /**
     * DELETE /productos/{id}
     */
    public function destroy(Request $request, Response $response, array $args): Response
    {
        $producto = Producto::find($args['id']);

        if (!$producto) {
            return Respuesta::json($response, false, 'Producto no encontrado', null, 404);
        }

        $producto->delete();

        return Respuesta::json($response, true, 'Producto eliminado correctamente');
    }

    /**
     * Validaciones obligatorias del enunciado:
     *  - el precio debe ser mayor a cero
     *  - no se permiten nombres vacíos
     *  - no se permiten productos duplicados
     * Devuelve un arreglo [campo => mensaje]; vacío si todo está bien.
     */
    private function validar(array $v, ?int $ignorarId): array
    {
        $errores = [];

        // Nombre
        if ($v['nombre'] === '') {
            $errores['nombre'] = 'El nombre es obligatorio';
        } elseif (mb_strlen($v['nombre']) > 150) {
            $errores['nombre'] = 'El nombre no puede superar 150 caracteres';
        } else {
            $duplicado = Producto::whereRaw('LOWER(nombre) = ?', [mb_strtolower($v['nombre'])])
                ->when($ignorarId, fn($q) => $q->where('id', '!=', $ignorarId))
                ->exists();
            if ($duplicado) {
                $errores['nombre'] = 'Ya existe un producto con ese nombre';
            }
        }

        // Precio
        if (!is_numeric($v['precio'])) {
            $errores['precio'] = 'El precio debe ser un número';
        } elseif ((float) $v['precio'] <= 0) {
            $errores['precio'] = 'El precio debe ser mayor a cero';
        }

        // Categoría
        if ($v['categoria_id'] === null || $v['categoria_id'] === '') {
            $errores['categoria_id'] = 'La categoría es obligatoria';
        } elseif (!is_numeric($v['categoria_id']) || !Categoria::whereKey((int) $v['categoria_id'])->exists()) {
            $errores['categoria_id'] = 'La categoría indicada no existe';
        }

        // Disponibilidad
        if ($v['disponible'] === null) {
            $errores['disponible'] = 'La disponibilidad debe ser verdadero o falso';
        }

        return $errores;
    }
}
