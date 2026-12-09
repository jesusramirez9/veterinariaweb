<?php

namespace App\Support;

use App\Models\Sucursal;

/**
 * Sucursal en la que trabaja el personal: la elegida en el módulo Sucursales (sesión),
 * la asignada al usuario o, si no hay ninguna, la primera.
 */
class SucursalActiva
{
    public static function id(): int
    {
        $id = session('sucursal_id') ?? auth()->user()?->sucursal_id;

        return (int) ($id ?? Sucursal::query()->orderBy('id')->value('id'));
    }

    public static function cambiar(int $id): void
    {
        session(['sucursal_id' => $id]);
    }

    public static function modelo(): Sucursal
    {
        return Sucursal::findOrFail(self::id());
    }
}
