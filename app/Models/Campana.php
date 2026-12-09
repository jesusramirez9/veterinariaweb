<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Campana extends Model
{
    /** Segmentos disponibles: clave => descripción */
    public const SEGMENTOS = [
        'vacunas' => 'Mascotas con vacuna vencida o por vencer',
        'senior' => 'Perros mayores de 7 años sin chequeo en 12 meses',
        'peluqueria' => 'Clientes de peluquería de los últimos 6 meses',
    ];

    /** Mensaje que recibe cada cliente según el segmento */
    public const MENSAJES = [
        'vacunas' => ['Es momento de vacunar', 'Una o más vacunas de tus mascotas vencen pronto o ya vencieron. Reserva su refuerzo en línea y mantenlas protegidas.', 'Reservar vacunación'],
        'senior' => ['Chequeo senior', 'Las mascotas mayores necesitan un chequeo al año con análisis. Reserva su chequeo senior y detectemos a tiempo cualquier problema.', 'Reservar chequeo'],
        'peluqueria' => ['Baño navideño', 'Deja a tu mascota lista para las fiestas. Reserva su baño y corte en línea.', 'Reservar baño'],
    ];

    protected $table = 'campanas';

    protected $guarded = [];

    protected $casts = ['enviada_at' => 'datetime'];

    /**
     * Clientes que reciben la campaña.
     *
     * @return Builder<User>
     */
    public function destinatarios(): Builder
    {
        $q = User::query()->whereDoesntHave('roles');

        return match ($this->clave) {
            'vacunas' => $q->whereHas('mascotas.vacunas', fn ($v) => $v->whereDate('refuerzo_en', '<=', today()->addDays(30))),
            'senior' => $q->whereHas('mascotas', fn ($m) => $m->where('especie', 'Perro')->whereDate('nacimiento', '<=', today()->subYears(7))
                ->whereDoesntHave('consultas', fn ($c) => $c->whereDate('fecha', '>=', today()->subYear()))),
            'peluqueria' => $q->whereHas('mascotas', fn ($m) => $m->whereIn('id', TurnoEstetica::where('inicio', '>=', now()->subMonths(6))->select('mascota_id'))),
            default => $q->whereRaw('1 = 0'),
        };
    }

    public function usaWhatsApp(): bool
    {
        return str_contains($this->canal, 'WhatsApp');
    }

    public function usaEmail(): bool
    {
        return str_contains($this->canal, 'Email');
    }
}
