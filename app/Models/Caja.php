<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Caja extends Model
{
    protected $table = 'cajas';

    protected $guarded = [];

    protected $casts = ['abierta_at' => 'datetime', 'cerrada_at' => 'datetime', 'monto_apertura' => 'decimal:2', 'monto_cierre' => 'decimal:2'];

    /** @return HasMany<MovimientoCaja, $this> */
    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoCaja::class);
    }

    /** @return BelongsTo<User, $this> */
    public function abiertaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'abierta_por');
    }

    /** @return BelongsTo<Sucursal, $this> */
    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    /**
     * Caja abierta de la sucursal, si la hay.
     */
    public static function abierta(?int $sucursalId): ?self
    {
        return static::where('sucursal_id', $sucursalId)->whereNull('cerrada_at')->latest('abierta_at')->first();
    }

    public function saldo(): float
    {
        return (float) $this->movimientos()->sum('monto');
    }
}
