<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    protected $table = 'productos';

    protected $guarded = [];

    protected $casts = ['precio' => 'decimal:2', 'vence_en' => 'date', 'activo' => 'boolean', 'en_tienda' => 'boolean'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return HasMany<MovimientoStock, $this> */
    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoStock::class);
    }

    /** @return HasMany<Lote, $this> */
    public function lotes(): HasMany
    {
        return $this->hasMany(Lote::class);
    }

    /**
     * Lote que sale primero (FEFO): el de vencimiento más cercano con existencias.
     */
    public function proximoLote(): ?Lote
    {
        return $this->lotes->where('cantidad', '>', 0)->sortBy(fn (Lote $l) => $l->vence_en->timestamp ?? PHP_INT_MAX)->first();
    }

    /**
     * Ajusta el stock y deja el movimiento registrado (llamar dentro de una transacción).
     * Entradas: con $lote se suman a ese lote (se crea si no existe).
     * Salidas: del lote indicado o, si no se indica, de los lotes que vencen primero (FEFO).
     */
    public function ajustarStock(int $cantidad, string $motivo, ?string $referencia = null, ?string $lote = null, ?\DateTimeInterface $venceEn = null): void
    {
        $this->increment('stock', $cantidad);
        $registrar = fn (int $q, ?Lote $l) => $this->movimientos()->create(['cantidad' => $q, 'lote_id' => $l?->id, 'motivo' => $motivo, 'referencia' => $referencia, 'user_id' => auth()->id()]);

        if ($cantidad >= 0) {
            $l = $lote ? $this->lotes()->firstOrCreate(['codigo' => $lote], ['vence_en' => $venceEn]) : null;
            $l?->increment('cantidad', $cantidad);
            $registrar($cantidad, $l);

            return;
        }

        $pendiente = -$cantidad;
        $lotes = $this->lotes()->where('cantidad', '>', 0)->lockForUpdate()
            ->when($lote, fn ($q) => $q->where('codigo', $lote))
            ->orderByRaw('vence_en is null')->orderBy('vence_en')->get();

        foreach ($lotes as $l) {
            $sale = min($pendiente, $l->cantidad);
            $l->decrement('cantidad', $sale);
            $registrar(-$sale, $l);
            $pendiente -= $sale;
            if ($pendiente === 0) {
                return;
            }
        }

        if ($pendiente > 0) {
            $registrar(-$pendiente, null); // existencias sin lote registrado
        }
    }

    public function bajoStock(): bool
    {
        return $this->stock < $this->stock_minimo;
    }
}
