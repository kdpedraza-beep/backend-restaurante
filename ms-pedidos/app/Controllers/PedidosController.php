<?php

namespace App\Controllers;

use App\Models\DetallePedido;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\Producto;
use Illuminate\Database\Capsule\Manager as DB;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class PedidosController
{
    private const ESTADOS = ['pendiente', 'en_preparacion', 'entregado', 'pagado', 'cancelado'];

    // Un pedido pagado o cancelado ya no puede cambiar de estado
    private const FINALES = ['pagado', 'cancelado'];

    // Solo se pueden agregar, modificar o quitar productos en estos estados
    private const EDITABLES = ['pendiente', 'en_preparacion'];

    /**
     * GET /pedidos
     * Filtros opcionales: ?estado=pendiente  ?mesa_id=2  ?fecha=AAAA-MM-DD
     */
    public function index(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $query = Pedido::with(['detalles', 'mesa']);

        if (!empty($params['estado'])) {
            $query->where('estado', $params['estado']);
        }
        if (!empty($params['mesa_id'])) {
            $query->where('mesa_id', (int) $params['mesa_id']);
        }
        if (!empty($params['fecha'])) {
            $query->where('fecha', $params['fecha']);
        }

        $pedidos = $query->orderByDesc('id')->get();

        return Respuesta::json($response, true, 'Listado de pedidos', $pedidos->toArray());
    }

    /**
     * GET /pedidos/{id}   (detalle completo del pedido)
     */
    public function show(Request $request, Response $response, array $args): Response
    {
        $pedido = $this->cargar($args['id']);

        if (!$pedido) {
            return Respuesta::json($response, false, 'Pedido no encontrado', null, 404);
        }

        return Respuesta::json($response, true, 'Pedido encontrado', $pedido->toArray());
    }

    /**
     * POST /pedidos
     * Body JSON: { "mesa_id": 2, "productos": [ { "producto_id": 1, "cantidad": 2 }, ... ] }
     * El nombre y el precio de cada producto se toman de la base de datos de productos.
     */
    public function store(Request $request, Response $response): Response
    {
        $data = $request->getParsedBody() ?? [];
        $errores = [];

        // Mesa
        $mesaId = $data['mesa_id'] ?? null;
        $mesa = null;
        if ($mesaId === null || $mesaId === '') {
            $errores['mesa_id'] = 'La mesa es obligatoria';
        } else {
            $mesa = is_numeric($mesaId) ? Mesa::find((int) $mesaId) : null;
            if (!$mesa) {
                $errores['mesa_id'] = 'La mesa indicada no existe';
            } elseif ($mesa->estado === 'disponible') {
                $errores['mesa_id'] = 'No se pueden registrar pedidos para la mesa ' . $mesa->numero . ' porque está disponible';
            } elseif ($mesa->estado === 'fuera_servicio') {
                $errores['mesa_id'] = 'La mesa ' . $mesa->numero . ' está fuera de servicio';
            }
        }

        // Productos (no se permiten pedidos vacíos ni cantidades menores a uno)
        [$lineas, $erroresLineas] = $this->validarLineas($data['productos'] ?? null);
        $errores = array_merge($errores, $erroresLineas);

        if ($errores) {
            return Respuesta::json($response, false, 'Datos inválidos', ['errores' => $errores], 422);
        }

        $pedido = DB::connection()->transaction(function () use ($mesa, $lineas) {
            $pedido = Pedido::create([
                'mesa_id'  => $mesa->id,
                'fecha'    => date('Y-m-d'),
                'hora'     => date('H:i:s'),
                'subtotal' => 0,
                'total'    => 0,
                'estado'   => 'pendiente',
            ]);

            foreach ($lineas as $linea) {
                $this->crearDetalle($pedido, $linea['producto'], $linea['cantidad']);
            }

            $this->recalcular($pedido);

            return $pedido;
        });

        return Respuesta::json($response, true, 'Pedido creado correctamente', $this->cargar($pedido->id)->toArray(), 201);
    }

    /**
     * POST /pedidos/{id}/productos
     * Agrega uno o varios productos. Si el producto ya está en el pedido, suma la cantidad.
     * Body JSON: { "productos": [ { "producto_id": 3, "cantidad": 1 } ] }
     */
    public function agregarProductos(Request $request, Response $response, array $args): Response
    {
        $pedido = Pedido::find($args['id']);

        if (!$pedido) {
            return Respuesta::json($response, false, 'Pedido no encontrado', null, 404);
        }
        if ($error = $this->errorNoEditable($pedido)) {
            return Respuesta::json($response, false, $error, null, 422);
        }

        $data = $request->getParsedBody() ?? [];
        [$lineas, $errores] = $this->validarLineas($data['productos'] ?? null);

        if ($errores) {
            return Respuesta::json($response, false, 'Datos inválidos', ['errores' => $errores], 422);
        }

        DB::connection()->transaction(function () use ($pedido, $lineas) {
            foreach ($lineas as $linea) {
                $existente = DetallePedido::where('pedido_id', $pedido->id)
                    ->where('producto_id', $linea['producto']->id)
                    ->first();

                if ($existente) {
                    // Se conserva el precio con el que ya estaba en el pedido
                    $nuevaCantidad = $existente->cantidad + $linea['cantidad'];
                    $existente->update([
                        'cantidad' => $nuevaCantidad,
                        'subtotal' => round($existente->precio_unitario * $nuevaCantidad, 2),
                    ]);
                } else {
                    $this->crearDetalle($pedido, $linea['producto'], $linea['cantidad']);
                }
            }

            $this->recalcular($pedido);
        });

        return Respuesta::json($response, true, 'Productos agregados al pedido', $this->cargar($pedido->id)->toArray());
    }

    /**
     * PUT /pedidos/{id}/productos/{detalle}
     * Modifica la cantidad de un producto del pedido. Body JSON: { "cantidad": 3 }
     */
    public function modificarCantidad(Request $request, Response $response, array $args): Response
    {
        $pedido = Pedido::find($args['id']);

        if (!$pedido) {
            return Respuesta::json($response, false, 'Pedido no encontrado', null, 404);
        }
        if ($error = $this->errorNoEditable($pedido)) {
            return Respuesta::json($response, false, $error, null, 422);
        }

        $detalle = DetallePedido::where('pedido_id', $pedido->id)->where('id', $args['detalle'])->first();

        if (!$detalle) {
            return Respuesta::json($response, false, 'El producto no está en el pedido', null, 404);
        }

        $data = $request->getParsedBody() ?? [];
        $cantidad = filter_var($data['cantidad'] ?? null, FILTER_VALIDATE_INT);

        if ($cantidad === false || $cantidad < 1) {
            return Respuesta::json($response, false, 'Datos inválidos', [
                'errores' => ['cantidad' => 'La cantidad debe ser un número entero mayor o igual a uno'],
            ], 422);
        }

        DB::connection()->transaction(function () use ($pedido, $detalle, $cantidad) {
            $detalle->update([
                'cantidad' => $cantidad,
                'subtotal' => round($detalle->precio_unitario * $cantidad, 2),
            ]);
            $this->recalcular($pedido);
        });

        return Respuesta::json($response, true, 'Cantidad actualizada', $this->cargar($pedido->id)->toArray());
    }

    /**
     * DELETE /pedidos/{id}/productos/{detalle}
     * Quita un producto del pedido (no se puede dejar el pedido vacío).
     */
    public function quitarProducto(Request $request, Response $response, array $args): Response
    {
        $pedido = Pedido::find($args['id']);

        if (!$pedido) {
            return Respuesta::json($response, false, 'Pedido no encontrado', null, 404);
        }
        if ($error = $this->errorNoEditable($pedido)) {
            return Respuesta::json($response, false, $error, null, 422);
        }

        $detalle = DetallePedido::where('pedido_id', $pedido->id)->where('id', $args['detalle'])->first();

        if (!$detalle) {
            return Respuesta::json($response, false, 'El producto no está en el pedido', null, 404);
        }

        if (DetallePedido::where('pedido_id', $pedido->id)->count() <= 1) {
            return Respuesta::json($response, false, 'No se puede dejar el pedido vacío. Si ya no se requiere, cancele el pedido', null, 422);
        }

        DB::connection()->transaction(function () use ($pedido, $detalle) {
            $detalle->delete();
            $this->recalcular($pedido);
        });

        return Respuesta::json($response, true, 'Producto eliminado del pedido', $this->cargar($pedido->id)->toArray());
    }

    /**
     * PUT /pedidos/{id}/estado
     * Body JSON: { "estado": "en_preparacion" }
     * Estados: pendiente, en_preparacion, entregado, pagado, cancelado
     */
    public function cambiarEstado(Request $request, Response $response, array $args): Response
    {
        $pedido = Pedido::find($args['id']);

        if (!$pedido) {
            return Respuesta::json($response, false, 'Pedido no encontrado', null, 404);
        }

        $data = $request->getParsedBody() ?? [];
        $estado = $data['estado'] ?? null;

        if (!in_array($estado, self::ESTADOS, true)) {
            return Respuesta::json($response, false, 'Datos inválidos', [
                'errores' => ['estado' => 'El estado debe ser: ' . implode(', ', self::ESTADOS)],
            ], 422);
        }

        if (in_array($pedido->estado, self::FINALES, true)) {
            return Respuesta::json($response, false, 'No se puede cambiar el estado de un pedido ' . $pedido->estado, null, 422);
        }

        if ($pedido->estado === $estado) {
            return Respuesta::json($response, false, 'El pedido ya se encuentra en estado ' . $estado, null, 422);
        }

        $pedido->update(['estado' => $estado]);

        return Respuesta::json($response, true, 'Estado del pedido actualizado', $this->cargar($pedido->id)->toArray());
    }

    // ------------------------------------------------------------------
    //  Ayudantes
    // ------------------------------------------------------------------

    private function cargar($id): ?Pedido
    {
        return Pedido::with(['detalles', 'mesa'])->find($id);
    }

    private function errorNoEditable(Pedido $pedido): ?string
    {
        if (!in_array($pedido->estado, self::EDITABLES, true)) {
            return 'No se pueden modificar los productos de un pedido ' . $pedido->estado;
        }
        return null;
    }

    /**
     * Valida la lista de productos recibida. Devuelve [lineas, errores], donde cada línea es
     * ['producto' => Producto, 'cantidad' => int]. Si un producto se repite, suma las cantidades.
     */
    private function validarLineas($productos): array
    {
        if (!is_array($productos) || count($productos) === 0) {
            return [[], ['productos' => 'El pedido debe tener al menos un producto']];
        }

        $errores = [];
        $lineas = [];

        foreach ($productos as $i => $item) {
            $clave = 'productos[' . $i . ']';

            if (!is_array($item)) {
                $errores[$clave] = 'Cada producto debe indicar producto_id y cantidad';
                continue;
            }

            $cantidad = filter_var($item['cantidad'] ?? null, FILTER_VALIDATE_INT);
            if ($cantidad === false || $cantidad < 1) {
                $errores[$clave . '.cantidad'] = 'La cantidad debe ser un número entero mayor o igual a uno';
            }

            $id = $item['producto_id'] ?? null;
            $producto = is_numeric($id) ? Producto::find((int) $id) : null;

            if (!$producto) {
                $errores[$clave . '.producto_id'] = 'El producto indicado no existe';
            } elseif (!$producto->disponible) {
                $errores[$clave . '.producto_id'] = 'El producto ' . $producto->nombre . ' no está disponible';
            }

            if ($cantidad !== false && $cantidad >= 1 && $producto && $producto->disponible) {
                if (isset($lineas[$producto->id])) {
                    $lineas[$producto->id]['cantidad'] += $cantidad;
                } else {
                    $lineas[$producto->id] = ['producto' => $producto, 'cantidad' => $cantidad];
                }
            }
        }

        return [array_values($lineas), $errores];
    }

    /** Guarda el producto en el pedido con una copia de su nombre y precio actuales. */
    private function crearDetalle(Pedido $pedido, Producto $producto, int $cantidad): void
    {
        DetallePedido::create([
            'pedido_id'       => $pedido->id,
            'producto_id'     => $producto->id,
            'nombre_producto' => $producto->nombre,
            'cantidad'        => $cantidad,
            'precio_unitario' => $producto->precio,
            'subtotal'        => round($producto->precio * $cantidad, 2),
        ]);
    }

    /** Cálculo automático: el subtotal es la suma de las líneas; el total es igual al subtotal. */
    private function recalcular(Pedido $pedido): void
    {
        $subtotal = round((float) DetallePedido::where('pedido_id', $pedido->id)->sum('subtotal'), 2);

        $pedido->update([
            'subtotal' => $subtotal,
            'total'    => $subtotal,
        ]);
    }
}
