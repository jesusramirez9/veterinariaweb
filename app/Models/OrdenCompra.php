<?php

namespace App\Models;

use App\Enums\EstadoCompra;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrdenCompra extends Model
{
    protected $table = 'ordenes_compra';

    protected $guarded = [];

    protected $casts = ['estado' => EstadoCompra::class, 'entrega_en' => 'date', 'recibida_at' => 'datetime', 'total' => 'decimal:2'];

    /** @return BelongsTo<Proveedor, $this> */
    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class);
    }

    /** @return HasMany<OrdenCompraItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrdenCompraItem::class);
    }
}
