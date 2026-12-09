<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversacion extends Model
{
    protected $table = 'conversaciones';

    protected $guarded = [];

    protected $casts = ['ultimo_mensaje_at' => 'datetime'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Mensaje, $this> */
    public function mensajes(): HasMany
    {
        return $this->hasMany(Mensaje::class)->oldest();
    }

    /**
     * Agrega un mensaje y actualiza los contadores de no leídos.
     */
    public function escribir(string $cuerpo, bool $desdeCliente, ?User $autor, string $canal): Mensaje
    {
        $m = $this->mensajes()->create(['cuerpo' => $cuerpo, 'desde_cliente' => $desdeCliente, 'user_id' => $autor?->id, 'canal' => $canal]);
        $this->increment($desdeCliente ? 'no_leidos_clinica' : 'no_leidos_cliente', 1, ['ultimo_mensaje_at' => $m->created_at]);

        return $m;
    }
}
