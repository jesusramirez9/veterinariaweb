<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TurnoEstetica extends Model
{
    public const ETAPAS = ['Recibido', 'En baño', 'Listo para recoger', 'Entregado'];

    protected $table = 'turnos_estetica';

    protected $guarded = [];

    protected $casts = ['inicio' => 'datetime'];

    /** @return BelongsTo<Mascota, $this> */
    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class)->withTrashed();
    }
}
