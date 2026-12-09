<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrdenLaboratorio extends Model
{
    protected $table = 'ordenes_laboratorio';

    protected $guarded = [];

    protected $casts = ['resultado_estimado_at' => 'datetime', 'resultados' => 'array', 'adjuntado_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (OrdenLaboratorio $o) => $o->codigo ??= 'L-'.str_pad((string) (max(900, (int) static::pluck('codigo')->map(fn (string $c) => (int) substr($c, 2))->max()) + 1), 4, '0', STR_PAD_LEFT));
    }

    /** @return BelongsTo<Mascota, $this> */
    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitado_por');
    }

    public function listo(): bool
    {
        return $this->estado === 'listo';
    }
}
