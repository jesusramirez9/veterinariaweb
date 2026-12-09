<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Cuenta por cobrar de la clínica (folio F-xxxx). Al pagarse se emite el comprobante electrónico.
 */
class Factura extends Model
{
    protected $table = 'facturas';

    protected $guarded = [];

    protected $casts = ['emitida_en' => 'date', 'vence_en' => 'date', 'pagada_at' => 'datetime', 'subtotal' => 'decimal:2', 'igv' => 'decimal:2', 'total' => 'decimal:2'];

    protected static function booted(): void
    {
        static::creating(fn (Factura $f) => $f->codigo ??= 'F-'.(max(2300, (int) static::pluck('codigo')->map(fn (string $c) => (int) substr($c, 2))->max()) + 1));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Mascota, $this> */
    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class)->withTrashed();
    }

    /** @return HasMany<FacturaItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(FacturaItem::class);
    }

    /** @return HasOne<Comprobante, $this> */
    public function comprobante(): HasOne
    {
        return $this->hasOne(Comprobante::class);
    }

    /** @param Builder<Factura> $q */
    public function scopePendientes(Builder $q): void
    {
        $q->whereNull('pagada_at');
    }

    /**
     * Pagada · Pendiente · Vencida y su tono de etiqueta.
     *
     * @return array{0: string, 1: 'ok'|'warn'|'bad'}
     */
    public function estado(): array
    {
        if ($this->pagada_at) {
            return ['Pagada', 'ok'];
        }

        return $this->vence_en->isPast() && ! $this->vence_en->isToday() ? ['Vencida', 'bad'] : ['Pendiente', 'warn'];
    }

    /**
     * Crea la cuenta con sus líneas (montos sin IGV) y calcula el IGV.
     *
     * @param  array<string, mixed>  $datos
     * @param  list<array{0: string, 1: float|int}>  $lineas
     */
    public static function crearConLineas(array $datos, array $lineas): self
    {
        $sub = round(array_sum(array_column($lineas, 1)), 2);
        $igv = round($sub * config('clinica.igv'), 2);
        $f = static::create([...$datos, 'subtotal' => $sub, 'igv' => $igv, 'total' => $sub + $igv]);
        foreach ($lineas as [$d, $m]) {
            $f->items()->create(['descripcion' => $d, 'monto' => $m]);
        }

        return $f;
    }
}
