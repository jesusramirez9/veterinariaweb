<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EstanciaGuarderia extends Model
{
    protected $table = 'estancias_guarderia';

    protected $guarded = [];

    protected $casts = ['desde' => 'date', 'hasta' => 'date'];

    /** @return BelongsTo<Mascota, $this> */
    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class)->withTrashed();
    }
}
