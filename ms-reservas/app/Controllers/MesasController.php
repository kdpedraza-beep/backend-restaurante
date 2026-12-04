<?php

namespace App\Controllers;

use App\Models\Mesa;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class MesasController
{
    private const ESTADOS = ['disponible', 'reservada', 'ocupada', 'fuera_servicio'];

    /**
     * GET /mesas            -> lista todas las mesas
     * GET /mesas?estado=... -> filtra por estado
     */
    public function index(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $query = Mesa::query();

        if (!empty($params['estado'])) {
            $query->where('estado', $params['estado']);
        }

        $mesas = $query->orderBy('id')->get();

        return Respuesta::json($response, true, 'Listado de mesas', $mesas->toArray());
    }

    /**
     * GET /mesas/{id}
     */
    public function show(Request $request, Response $response, array $args): Response
    {
        $mesa = Mesa::find($args['id']);

        if (!$mesa) {
            return Respuesta::json($response, false, 'Mesa no encontrada', null, 404);
        }

        return Respuesta::json($response, true, 'Mesa encontrada', $mesa->toArray());
    }

    /**
     * POST /mesas
     * Body JSON: { "numero": "MESA-5", "capacidad": 4, "estado": "disponible" }
     */
    public function store(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody() ?? [];

        $valores = [
            'numero'    => trim((string) ($data['numero'] ?? '')),
            'capacidad' => $data['capacidad'] ?? null,
            'estado'    => $data['estado'] ?? 'disponible',
        ];

        $errores = $this->validar($valores, null);
        if ($errores) {
            return Respuesta::json($response, false, 'Datos inválidos', ['errores' => $errores], 422);
        }

        $valores['capacidad'] = (int) $valores['capacidad'];
        $mesa = Mesa::create($valores)->fresh();

        return Respuesta::json($response, true, 'Mesa creada correctamente', $mesa->toArray(), 201);
    }

    /**
     * PUT /mesas/{id}
     * Permite modificar la capacidad y el estado (solo cambia los campos enviados).
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        $mesa = Mesa::find($args['id']);

        if (!$mesa) {
            return Respuesta::json($response, false, 'Mesa no encontrada', null, 404);
        }

        $data = $request->getParsedBody() ?? [];

        $valores = [
            'numero'    => $mesa->numero,
            'capacidad' => array_key_exists('capacidad', $data) ? $data['capacidad'] : $mesa->capacidad,
            'estado'    => array_key_exists('estado', $data) ? $data['estado'] : $mesa->estado,
        ];

        $errores = $this->validar($valores, (int) $mesa->id);
        if ($errores) {
            return Respuesta::json($response, false, 'Datos inválidos', ['errores' => $errores], 422);
        }

        $mesa->update([
            'capacidad' => (int) $valores['capacidad'],
            'estado'    => $valores['estado'],
        ]);

        return Respuesta::json($response, true, 'Mesa actualizada correctamente', $mesa->fresh()->toArray());
    }

    /**
     * PUT /mesas/{id}/estado
     * Body JSON: { "estado": "ocupada" }
     * Estados: disponible, reservada, ocupada, fuera_servicio
     */
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $mesa = Mesa::find($args['id']);

        if (!$mesa) {
            return Respuesta::json($response, false, 'Mesa no encontrada', null, 404);
        }

        $data = $request->getParsedBody() ?? [];
        $estado = $data['estado'] ?? null;

        if (!in_array($estado, self::ESTADOS, true)) {
            return Respuesta::json($response, false, 'Datos inválidos', [
                'errores' => ['estado' => 'El estado debe ser: ' . implode(', ', self::ESTADOS)],
            ], 422);
        }

        $mesa->update(['estado' => $estado]);

        return Respuesta::json($response, true, 'Estado de la mesa actualizado', $mesa->fresh()->toArray());
    }

    /**
     * Validaciones del enunciado:
     *  - no se permiten mesas duplicadas
     *  - la capacidad debe ser mayor a cero
     */
    private function validar(array $v, ?int $ignorarId): array
    {
        $errores = [];

        // Número de mesa
        if ($v['numero'] === '') {
            $errores['numero'] = 'El número de la mesa es obligatorio';
        } elseif (mb_strlen($v['numero']) > 20) {
            $errores['numero'] = 'El número de la mesa no puede superar 20 caracteres';
        } else {
            $duplicada = Mesa::whereRaw('LOWER(numero) = ?', [mb_strtolower($v['numero'])])
                ->when($ignorarId, fn($q) => $q->where('id', '!=', $ignorarId))
                ->exists();
            if ($duplicada) {
                $errores['numero'] = 'Ya existe una mesa con ese número';
            }
        }

        // Capacidad
        $capacidad = filter_var($v['capacidad'], FILTER_VALIDATE_INT);
        if ($capacidad === false) {
            $errores['capacidad'] = 'La capacidad debe ser un número entero';
        } elseif ($capacidad <= 0) {
            $errores['capacidad'] = 'La capacidad debe ser mayor a cero';
        }

        // Estado
        if (!in_array($v['estado'], self::ESTADOS, true)) {
            $errores['estado'] = 'El estado debe ser: ' . implode(', ', self::ESTADOS);
        }

        return $errores;
    }
}
