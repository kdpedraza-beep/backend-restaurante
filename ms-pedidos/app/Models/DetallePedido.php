<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetallePedido extends Model
{
    protected $table = 'detalles_pedidos';

    protected $fillable = [
        'pedido_id',
        'producto_id',
        'nombre_producto',
        'cantidad',
        'precio_unitario',
        'subtotal',
    ];

    protected $casts = [
        'pedido_id'       => 'integer',
        'producto_id'     => 'integer',
        'cantidad'        => 'integer',
        'precio_unitario' => 'float',
        'subtotal'        => 'float',
    ];
}
