<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Solo se usa para validar el token (lectura) contra la base de datos de ms-auth.
 */
class Usuario extends Model
{
    protected $connection = 'auth';
    protected $table = 'usuarios';

    protected $hidden = ['contrasena', 'token'];

    protected $casts = [
        'sesion_activa' => 'boolean',
    ];
}
