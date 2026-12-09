<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $table = 'planes';

    protected $guarded = [];

    protected $casts = ['precio' => 'decimal:2', 'beneficios' => 'array', 'incluye' => 'array', 'popular' => 'boolean'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
