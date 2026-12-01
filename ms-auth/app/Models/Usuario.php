<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Usuario extends Model
{
    protected $table = 'usuarios';

    // La contraseña y el token nunca se devuelven al convertir el modelo a JSON
    protected $hidden = ['contrasena', 'token'];

    protected $casts = [
        'sesion_activa' => 'boolean',
    ];
}
