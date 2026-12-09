<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class Consulta extends Model
{
    protected $table = 'consultas';

    protected $guarded = [];

    protected $casts = ['fecha' => 'date'];

    public function mascota(): BelongsTo { return $this->belongsTo(Mascota::class); }
    public function veterinario(): BelongsTo { return $this->belongsTo(User::class, 'veterinario_id'); }
}
