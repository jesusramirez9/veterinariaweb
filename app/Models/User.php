<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $document
 * @property string|null $phone
 * @property string|null $address
 * @property bool $marketing_opt_in
 * @property int|null $sucursal_id
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'document', 'phone', 'address', 'marketing_opt_in', 'sucursal_id', 'cmvp', 'cargo', 'horario', 'avisos_leidos_at'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'password' => 'hashed',
            'marketing_opt_in' => 'boolean',
            'avisos_leidos_at' => 'datetime',
        ];
    }

    /** @return HasMany<Mascota, $this> */
    public function mascotas(): HasMany
    {
        return $this->hasMany(Mascota::class);
    }

    /** @return HasManyThrough<Cita, Mascota, $this> */
    public function citas(): HasManyThrough
    {
        return $this->hasManyThrough(Cita::class, Mascota::class);
    }

    /** @return HasMany<Pedido, $this> */
    public function pedidos(): HasMany
    {
        return $this->hasMany(Pedido::class);
    }

    /** @return HasMany<Factura, $this> */
    public function facturas(): HasMany
    {
        return $this->hasMany(Factura::class);
    }

    /** @return HasMany<Comprobante, $this> */
    public function comprobantes(): HasMany
    {
        return $this->hasMany(Comprobante::class);
    }

    /** @return HasMany<Suscripcion, $this> */
    public function suscripciones(): HasMany
    {
        return $this->hasMany(Suscripcion::class);
    }

    /**
     * Mayor porcentaje de descuento en tienda que dan los planes activos del cliente para una categoría.
     *
     * @return array{0: int, 1: ?string} [porcentaje, nombre del plan]
     */
    public function descuentoTienda(string $categoria): array
    {
        $mejor = [0, null];
        foreach ($this->suscripciones()->with('plan')->where('estado', 'activa')->get() as $s) {
            $inc = $s->plan->incluye;
            $pct = (int) ($inc['descuento'] ?? 0);
            $cats = $inc['descuento_categorias'] ?? null;
            if ($pct > $mejor[0] && ($cats === null || in_array($categoria, $cats, true))) {
                $mejor = [$pct, $s->plan->nombre];
            }
        }

        return $mejor;
    }

    /** @return HasOne<Conversacion, $this> */
    public function conversacion(): HasOne
    {
        return $this->hasOne(Conversacion::class);
    }

    /**
     * Conversación del cliente con la clínica (se crea al primer mensaje).
     */
    public function conversacionConClinica(): Conversacion
    {
        return $this->conversacion()->firstOrCreate([]);
    }

    /**
     * Código de cliente: C-0091.
     */
    public function codigoCliente(): string
    {
        return 'C-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /** @return BelongsTo<Sucursal, $this> */
    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    /**
     * Personal de la clínica (cualquier rol definido en config/clinica.php).
     */
    public function esPersonal(): bool
    {
        return $this->hasAnyRole(array_keys(config('clinica.roles')));
    }

    /**
     * Iniciales del nombre (máximo dos letras).
     */
    public function iniciales(): string
    {
        return collect(explode(' ', $this->name))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('');
    }
}
