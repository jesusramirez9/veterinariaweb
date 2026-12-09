<?php

namespace App\Support;

use App\Models\Producto;
use Illuminate\Support\Collection;

// Carrito en sesión: funciona para visitantes y clientes.
class Cart
{
    private const KEY = 'carrito';

    /** @return array<int, int> producto_id => cantidad */
    public static function raw(): array
    {
        return session(self::KEY, []);
    }

    public static function add(int $id, int $qty = 1): void
    {
        self::set($id, self::qty($id) + $qty);
    }

    public static function set(int $id, int $qty): void
    {
        $c = self::raw();
        if ($qty <= 0) {
            unset($c[$id]);
        } else {
            $c[$id] = $qty;
        }
        session([self::KEY => $c]);
    }

    public static function qty(int $id): int
    {
        return self::raw()[$id] ?? 0;
    }

    public static function count(): int
    {
        return array_sum(self::raw());
    }

    public static function clear(): void
    {
        session()->forget(self::KEY);
    }

    /** @return Collection<int, object{producto: Producto, cantidad: int, total: float}&\stdClass> */
    public static function lines(): Collection
    {
        $c = self::raw();
        if ($c === []) {
            return collect();
        }

        return Producto::whereIn('id', array_keys($c))->get()
            ->map(fn (Producto $p) => (object) ['producto' => $p, 'cantidad' => $c[$p->id], 'total' => (float) $p->precio * $c[$p->id]]);
    }
}
