<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $table = 'productos';

    protected $guarded = [];

    protected $casts = ['precio' => 'decimal:2', 'vence_en' => 'date', 'activo' => 'boolean'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function bajoStock(): bool
    {
        return $this->stock < $this->stock_minimo;
    }
}
