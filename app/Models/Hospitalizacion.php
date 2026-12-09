<?php

namespace App\Models;

use App\Enums\EstadoHospitalizacion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Hospitalizacion extends Model
{
    protected $table = 'hospitalizaciones';

    protected $guarded = [];

    protected $casts = ['estado' => EstadoHospitalizacion::class, 'ingreso_at' => 'datetime', 'alta_at' => 'datetime', 'temperatura' => 'decimal:1'];

    /** @return BelongsTo<Mascota, $this> */
    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class)->withTrashed();
    }
}
