<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Datos del comprobante de compra (Registro de Compras / PLE 8.1)
        Schema::table('gastos', function (Blueprint $t) {
            $t->string('comprobante_tipo', 2)->nullable()->after('categoria'); // tabla 10 SUNAT: 01 factura · 14 servicios públicos
            $t->string('serie', 4)->nullable()->after('comprobante_tipo');
            $t->string('numero', 20)->nullable()->after('serie');
            $t->string('proveedor_ruc', 11)->nullable()->after('proveedor');
            $t->date('emitido_en')->nullable()->after('numero');
        });
    }

    public function down(): void
    {
        Schema::table('gastos', fn (Blueprint $t) => $t->dropColumn(['comprobante_tipo', 'serie', 'numero', 'proveedor_ruc', 'emitido_en']));
    }
};
