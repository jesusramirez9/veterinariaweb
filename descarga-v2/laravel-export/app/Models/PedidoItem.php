<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class PedidoItem extends Model
{
    protected $table = 'pedido_items';

    protected $guarded = [];

    public $timestamps = false;

    public function producto(): BelongsTo { return $this->belongsTo(Producto::class); }
}
