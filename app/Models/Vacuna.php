<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vacuna extends Model
{
    protected $table = 'vacunas';

    protected $guarded = [];

    protected $casts = ['aplicada_en' => 'date', 'refuerzo_en' => 'date'];

    /** @return BelongsTo<Mascota, $this> */
    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class);
    }

    /**
     * Estado de la vacuna y tono de la etiqueta.
     *
     * @return array{0: string, 1: 'ok'|'warn'|'bad'}
     */
    public function estado(): array
    {
        if (! $this->refuerzo_en) {
            return ['Vigente', 'ok'];
        }
        if ($this->refuerzo_en->isPast()) {
            return ['Vencida', 'bad'];
        }

        return $this->refuerzo_en->lte(now()->addDays(30)) ? ['Vence pronto', 'warn'] : ['Vigente', 'ok'];
    }
}
