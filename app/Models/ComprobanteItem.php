<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComprobanteItem extends Model
{
    protected $table = 'comprobante_items';

    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['precio_unitario' => 'decimal:2', 'total' => 'decimal:2'];
}
