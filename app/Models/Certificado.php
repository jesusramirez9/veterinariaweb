<?php

namespace App\Models;

use App\Enums\TipoCertificado;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificado extends Model
{
    protected $table = 'certificados';

    protected $guarded = [];

    protected $casts = ['tipo' => TipoCertificado::class, 'firmado_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(fn (Certificado $c) => $c->codigo ??= 'CERT-'.(max(2040, (int) static::pluck('codigo')->map(fn (string $x) => (int) substr($x, 5))->max()) + 1));
    }

    /** @return BelongsTo<Mascota, $this> */
    public function mascota(): BelongsTo
    {
        return $this->belongsTo(Mascota::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function firmante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'firmado_por');
    }
}
