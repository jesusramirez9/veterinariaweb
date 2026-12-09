<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Servicio extends Model
{
    protected $table = 'servicios';

    protected $guarded = [];

    protected $casts = ['precio' => 'decimal:2', 'es_teleconsulta' => 'boolean', 'activo' => 'boolean'];
}
