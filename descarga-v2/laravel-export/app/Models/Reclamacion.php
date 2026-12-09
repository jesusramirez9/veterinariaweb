<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reclamacion extends Model
{
    protected $table = 'reclamaciones';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::creating(function (Reclamacion $r) {
            $n = static::whereYear('created_at', now()->year)->count() + 1;
            $r->numero ??= str_pad((string) $n, 6, '0', STR_PAD_LEFT).'-'.now()->year;
        });
    }
}
