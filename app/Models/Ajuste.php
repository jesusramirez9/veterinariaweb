<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Ajustes clave → valor (JSON) editables desde Configuración.
 */
class Ajuste extends Model
{
    protected $table = 'ajustes';

    protected $primaryKey = 'clave';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = ['valor' => 'json'];

    public static function valor(string $clave, mixed $defecto = null): mixed
    {
        return static::find($clave)->valor ?? $defecto;
    }

    public static function guardar(string $clave, mixed $valor): void
    {
        static::updateOrCreate(['clave' => $clave], ['valor' => $valor]);
    }
}
