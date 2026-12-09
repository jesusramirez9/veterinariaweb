<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FacturaItem extends Model
{
    protected $table = 'factura_items';

    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['monto' => 'decimal:2'];
}
