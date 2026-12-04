<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Solo lectura: la tabla productos pertenece a ms-productos.
 */
class Producto extends Model
{
    protected $connection = 'productos';
    protected $table = 'productos';

    protected $casts = [
        'precio'     => 'float',
        'disponible' => 'boolean',
    ];
}
