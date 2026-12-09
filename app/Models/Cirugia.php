<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cirugia extends Model
{
    public const CHECKLIST = ['Consentimiento firmado', 'Ayuno de 8 h confirmado', 'Exámenes pre-quirúrgicos', 'Kit quirúrgico esterilizado'];

    protected $table = 'cirugias';

    protected $guarded = [];

    protected $casts = ['inicio' => 'datetime', 'checklist' => 'array'];

    /** @return BelongsTo<Mascota, $this> */
    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function cirujano(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cirujano_id');
    }

    public function listos(): int
    {
        return count(array_filter($this->checklist ?? []));
    }

    public function lista(): bool
    {
        return $this->listos() === count(self::CHECKLIST);
    }
}
