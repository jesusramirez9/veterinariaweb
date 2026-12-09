<?php

namespace App\Models;

use App\Enums\NivelTriaje;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Emergencia extends Model
{
    protected $table = 'emergencias';

    protected $guarded = [];

    protected $casts = ['nivel' => NivelTriaje::class, 'llegada_at' => 'datetime', 'atendida_at' => 'datetime'];

    /** @return BelongsTo<Mascota, $this> */
    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function veterinario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'veterinario_id');
    }
}
