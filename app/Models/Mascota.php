<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Mascota extends Model
{
    protected $table = 'mascotas';

    protected $guarded = [];

    use SoftDeletes;

    protected $casts = ['nacimiento' => 'date', 'peso_kg' => 'decimal:2'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Vacuna, $this> */
    public function vacunas(): HasMany
    {
        return $this->hasMany(Vacuna::class)->latest('aplicada_en');
    }

    /** @return HasMany<Consulta, $this> */
    public function consultas(): HasMany
    {
        return $this->hasMany(Consulta::class)->latest('fecha');
    }

    /** @return HasMany<Cita, $this> */
    public function citas(): HasMany
    {
        return $this->hasMany(Cita::class);
    }

    /** @return HasMany<Adjunto, $this> */
    public function adjuntos(): HasMany
    {
        return $this->hasMany(Adjunto::class);
    }

    /** @return HasMany<Receta, $this> */
    public function recetas(): HasMany
    {
        return $this->hasMany(Receta::class)->latest('emitida_en');
    }

    public function edad(): string
    {
        if (! $this->nacimiento) {
            return '—';
        }
        $meses = (int) $this->nacimiento->diffInMonths(now());

        return $meses < 12 ? max($meses, 1).' meses' : intdiv($meses, 12).(intdiv($meses, 12) === 1 ? ' año' : ' años');
    }
}
