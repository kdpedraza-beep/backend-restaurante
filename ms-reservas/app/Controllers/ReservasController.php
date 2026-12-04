<?php

namespace App\Controllers;

use App\Models\Mesa;
use App\Models\Reserva;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ReservasController
{
    private const ESTADOS = ['pendiente', 'confirmada', 'cancelada', 'finalizada'];

    // Una reserva cancelada o finalizada ya no se puede modificar
    private const FINALES = ['cancelada', 'finalizada'];

    /**
     * GET /reservas
     * Filtros opcionales (query string):
     *   ?fecha=2027-12-20   -> por fecha
     *   ?cliente=Carlos     -> por nombre del cliente (coincidencia parcial)
     *   ?estado=confirmada  -> por estado
     */
    public function index(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $query = Reserva::with('mesa');

        if (!empty($params['fecha'])) {
            if (!$this->fechaValida($params['fecha'])) {
                return Respuesta::json($response, false, 'Datos inválidos', [
                    'errores' => ['fecha' => 'La fecha debe tener el formato AAAA-MM-DD'],
                ], 422);
            }
            $query->where('fecha', $params['fecha']);
        }

        if (!empty($params['cliente'])) {
            $query->where('nombre_cliente', 'like', '%' . $params['cliente'] . '%');
        }

        if (!empty($params['estado'])) {
            $query->where('estado', $params['estado']);
        }

        $reservas = $query->orderBy('fecha')->orderBy('hora')->get();

        return Respuesta::json($response, true, 'Listado de reservas', $reservas->toArray());
    }

    /**
     * GET /reservas/{id}
     */
    public function show(Request $request, Response $response, array $args): Response
    {
        $reserva = Reserva::with('mesa')->find($args['id']);

        if (!$reserva) {
            return Respuesta::json($response, false, 'Reserva no encontrada', null, 404);
        }

        return Respuesta::json($response, true, 'Reserva encontrada', $reserva->toArray());
    }

    /**
     * POST /reservas
     * Body JSON: { "nombre_cliente", "telefono_cliente", "cantidad_personas",
     *              "fecha" (AAAA-MM-DD), "hora" (HH:MM), "mesa_id", "observaciones"? }
     * La reserva se crea siempre en estado "pendiente".
     */
    public function store(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody() ?? [];

        $valores = [
            'nombre_cliente'    => trim((string) ($data['nombre_cliente'] ?? '')),
            'telefono_cliente'  => trim((string) ($data['telefono_cliente'] ?? '')),
            'cantidad_personas' => $data['cantidad_personas'] ?? null,
            'fecha'             => trim((string) ($data['fecha'] ?? '')),
            'hora'              => $this->normalizarHora(trim((string) ($data['hora'] ?? ''))),
            'observaciones'     => isset($data['observaciones']) ? trim((string) $data['observaciones']) : null,
            'mesa_id'           => $data['mesa_id'] ?? null,
        ];

        $errores = $this->validar($valores, null);
        if ($errores) {
            return Respuesta::json($response, false, 'Datos inválidos', ['errores' => $errores], 422);
        }

        $valores['cantidad_personas'] = (int) $valores['cantidad_personas'];
        $valores['mesa_id'] = (int) $valores['mesa_id'];
        $valores['estado'] = 'pendiente';

        $reserva = Reserva::create($valores)->fresh('mesa');

        return Respuesta::json($response, true, 'Reserva creada correctamente', $reserva->toArray(), 201);
    }

    /**
     * PUT /reservas/{id}
     * Permite modificar fecha, hora, mesa, cantidad de personas y observaciones
     * (solo cambia los campos enviados).
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        $actual = Reserva::find($args['id']);

        if (!$actual) {
            return Respuesta::json($response, false, 'Reserva no encontrada', null, 404);
        }

        if (in_array($actual->estado, self::FINALES, true)) {
            return Respuesta::json($response, false, 'No se puede modificar una reserva cancelada o finalizada', null, 422);
        }

        $data = $request->getParsedBody() ?? [];

        $valores = [
            'nombre_cliente'    => $actual->nombre_cliente,
            'telefono_cliente'  => $actual->telefono_cliente,
            'cantidad_personas' => array_key_exists('cantidad_personas', $data) ? $data['cantidad_personas'] : $actual->cantidad_personas,
            'fecha'             => array_key_exists('fecha', $data) ? trim((string) $data['fecha']) : $actual->fecha,
            'hora'              => array_key_exists('hora', $data) ? $this->normalizarHora(trim((string) $data['hora'])) : $actual->hora,
            'observaciones'     => array_key_exists('observaciones', $data) ? trim((string) $data['observaciones']) : $actual->observaciones,
            'mesa_id'           => array_key_exists('mesa_id', $data) ? $data['mesa_id'] : $actual->mesa_id,
        ];

        $errores = $this->validar($valores, $actual);
        if ($errores) {
            return Respuesta::json($response, false, 'Datos inválidos', ['errores' => $errores], 422);
        }

        $actual->update([
            'cantidad_personas' => (int) $valores['cantidad_personas'],
            'fecha'             => $valores['fecha'],
            'hora'              => $valores['hora'],
            'observaciones'     => $valores['observaciones'],
            'mesa_id'           => (int) $valores['mesa_id'],
        ]);

        return Respuesta::json($response, true, 'Reserva actualizada correctamente', $actual->fresh('mesa')->toArray());
    }

    /**
     * PUT /reservas/{id}/estado
     * Body JSON: { "estado": "confirmada" }
     * Estados: pendiente, confirmada, cancelada, finalizada
     */
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $data = $request->getParsedBody() ?? [];
        $estado = $data['estado'] ?? null;

        if (!in_array($estado, self::ESTADOS, true)) {
            return Respuesta::json($response, false, 'Datos inválidos', [
                'errores' => ['estado' => 'El estado debe ser: ' . implode(', ', self::ESTADOS)],
            ], 422);
        }

        return $this->aplicarEstado($response, $args['id'], $estado);
    }

    /**
     * PUT /reservas/{id}/cancelar
     */
    public function cancelar(Request $request, Response $response, array $args): Response
    {
        return $this->aplicarEstado($response, $args['id'], 'cancelada');
    }

    private function aplicarEstado(Response $response, $id, string $estado): Response
    {
        $reserva = Reserva::find($id);

        if (!$reserva) {
            return Respuesta::json($response, false, 'Reserva no encontrada', null, 404);
        }

        if (in_array($reserva->estado, self::FINALES, true)) {
            return Respuesta::json($response, false, 'No se puede modificar una reserva cancelada o finalizada', null, 422);
        }

        if ($reserva->estado === $estado) {
            return Respuesta::json($response, false, 'La reserva ya se encuentra en estado ' . $estado, null, 422);
        }

        $reserva->update(['estado' => $estado]);

        $mensaje = $estado === 'cancelada' ? 'Reserva cancelada correctamente' : 'Estado de la reserva actualizado';

        return Respuesta::json($response, true, $mensaje, $reserva->fresh('mesa')->toArray());
    }

    /**
     * Validaciones obligatorias del enunciado:
     *  - no permitir reservas en fechas pasadas
     *  - no permitir reservar mesas fuera de servicio
     *  - validar la capacidad máxima de la mesa
     *  - no permitir doble reserva para la misma mesa y horario
     *
     * Al editar ($actual != null) solo se revisan las reglas que dependen de lo que cambió.
     * Devuelve un arreglo [campo => mensaje]; vacío si todo está bien.
     */
    private function validar(array $v, ?Reserva $actual): array
    {
        $errores = [];

        if ($v['nombre_cliente'] === '') {
            $errores['nombre_cliente'] = 'El nombre del cliente es obligatorio';
        } elseif (mb_strlen($v['nombre_cliente']) > 150) {
            $errores['nombre_cliente'] = 'El nombre del cliente no puede superar 150 caracteres';
        }

        if ($v['telefono_cliente'] === '') {
            $errores['telefono_cliente'] = 'El teléfono del cliente es obligatorio';
        } elseif (mb_strlen($v['telefono_cliente']) > 30) {
            $errores['telefono_cliente'] = 'El teléfono no puede superar 30 caracteres';
        }

        $personas = filter_var($v['cantidad_personas'], FILTER_VALIDATE_INT);
        if ($personas === false || $personas <= 0) {
            $errores['cantidad_personas'] = 'La cantidad de personas debe ser un número entero mayor a cero';
        }

        if (!$this->fechaValida($v['fecha'])) {
            $errores['fecha'] = 'La fecha debe tener el formato AAAA-MM-DD';
        }

        if (!$this->horaValida($v['hora'])) {
            $errores['hora'] = 'La hora debe tener el formato HH:MM';
        }

        $mesa = null;
        if ($v['mesa_id'] === null || $v['mesa_id'] === '') {
            $errores['mesa_id'] = 'La mesa es obligatoria';
        } else {
            $mesa = is_numeric($v['mesa_id']) ? Mesa::find((int) $v['mesa_id']) : null;
            if (!$mesa) {
                $errores['mesa_id'] = 'La mesa indicada no existe';
            }
        }

        // ¿Qué cambió respecto a la reserva guardada? (al crear, todo cuenta como cambio)
        $cambioHorario  = $actual === null || $v['fecha'] !== $actual->fecha || $v['hora'] !== $actual->hora;
        $cambioMesa     = $actual === null || (int) $v['mesa_id'] !== (int) $actual->mesa_id;
        $cambioCantidad = $actual === null || (int) $personas !== (int) $actual->cantidad_personas;

        $fechaHoraOk = !isset($errores['fecha']) && !isset($errores['hora']);

        // No permitir fechas pasadas
        if ($fechaHoraOk && $cambioHorario && ($v['fecha'] . ' ' . $v['hora']) < date('Y-m-d H:i:s')) {
            $errores['fecha'] = 'No se permiten reservas en fechas u horas pasadas';
        }

        if ($mesa) {
            // No permitir mesas fuera de servicio
            if ($cambioMesa && $mesa->estado === 'fuera_servicio') {
                $errores['mesa_id'] = 'La mesa ' . $mesa->numero . ' está fuera de servicio';
            }
            // Capacidad máxima
            elseif (($cambioMesa || $cambioCantidad) && $personas !== false && $personas > $mesa->capacidad) {
                $errores['cantidad_personas'] = 'La mesa ' . $mesa->numero . ' tiene una capacidad máxima de ' . $mesa->capacidad . ' personas';
            }

            // Doble reserva: misma mesa, misma fecha y misma hora (las canceladas no cuentan)
            if ($fechaHoraOk && ($cambioHorario || $cambioMesa)) {
                $ocupada = Reserva::where('mesa_id', $mesa->id)
                    ->where('fecha', $v['fecha'])
                    ->where('hora', $v['hora'])
                    ->where('estado', '!=', 'cancelada')
                    ->when($actual, fn($q) => $q->where('id', '!=', $actual->id))
                    ->exists();
                if ($ocupada) {
                    $errores['hora'] = 'La mesa ' . $mesa->numero . ' ya tiene una reserva en esa fecha y hora';
                }
            }
        }

        return $errores;
    }

    private function fechaValida(string $fecha): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $fecha);
        return $d !== false && $d->format('Y-m-d') === $fecha;
    }

    private function horaValida(string $hora): bool
    {
        return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d:[0-5]\d$/', $hora);
    }

    /** Acepta "19:00" y lo convierte a "19:00:00" (el formato de la columna TIME). */
    private function normalizarHora(string $hora): string
    {
        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora) ? $hora . ':00' : $hora;
    }
}
