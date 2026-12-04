<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Solo lectura: la tabla mesas pertenece a ms-reservas.
 */
class Mesa extends Model
{
    protected $connection = 'reservas';
    protected $table = 'mesas';

    protected $casts = [
        'capacidad' => 'integer',
    ];
}
