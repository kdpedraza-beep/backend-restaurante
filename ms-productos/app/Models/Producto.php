<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $table = 'productos';

    protected $fillable = ['nombre', 'descripcion', 'precio', 'disponible', 'categoria_id'];

    protected $casts = [
        'precio'       => 'float',
        'disponible'   => 'boolean',
        'categoria_id' => 'integer',
    ];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }
}
