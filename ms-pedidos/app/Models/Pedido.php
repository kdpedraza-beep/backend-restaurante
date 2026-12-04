<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    protected $table = 'pedidos';

    protected $fillable = ['mesa_id', 'fecha', 'hora', 'subtotal', 'total', 'estado'];

    protected $casts = [
        'mesa_id'  => 'integer',
        'subtotal' => 'float',
        'total'    => 'float',
    ];

    // Se incluye siempre en el JSON: suma de las cantidades de todos los productos
    protected $appends = ['cantidad_total'];

    public function detalles()
    {
        return $this->hasMany(DetallePedido::class, 'pedido_id')->orderBy('id');
    }

    // La mesa vive en otra base de datos (solo lectura)
    public function mesa()
    {
        return $this->belongsTo(Mesa::class, 'mesa_id');
    }

    public function getCantidadTotalAttribute(): int
    {
        return (int) $this->detalles->sum('cantidad');
    }
}
