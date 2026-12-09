<?php

namespace App\Models;

use App\Enums\EstadoSunat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Comprobante electrónico SUNAT (boleta B001 / factura F001).
 */
class Comprobante extends Model
{
    protected $table = 'comprobantes';

    protected $guarded = [];

    protected $casts = ['estado_sunat' => EstadoSunat::class, 'enviado_at' => 'datetime', 'subtotal' => 'decimal:2', 'igv' => 'decimal:2', 'total' => 'decimal:2'];

    protected $hidden = ['xml', 'cdr'];

    /** @return HasMany<ComprobanteItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ComprobanteItem::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Pedido, $this> */
    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    /** @return BelongsTo<Factura, $this> */
    public function factura(): BelongsTo
    {
        return $this->belongsTo(Factura::class);
    }

    /** B001-0482 */
    public function folio(): string
    {
        return $this->serie.'-'.str_pad((string) $this->numero, 4, '0', STR_PAD_LEFT);
    }

    public function tipoLabel(): string
    {
        return $this->tipo === 'factura' ? 'Factura' : 'Boleta';
    }
}
