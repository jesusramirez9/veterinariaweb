<?php

namespace App\Models;

use App\Enums\EstadoPedido;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    protected $table = 'pedidos';

    protected $guarded = [];

    protected $casts = ['estado' => EstadoPedido::class, 'subtotal' => 'decimal:2', 'envio' => 'decimal:2', 'total' => 'decimal:2'];

    protected static function booted(): void
    {
        static::creating(fn (Pedido $p) => $p->codigo ??= 'P-'.(10000 + (int) static::max('id') + 1));
    }

    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }
}
