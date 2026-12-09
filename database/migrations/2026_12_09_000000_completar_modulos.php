<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('cargo', 40)->nullable()->after('cmvp');      // «Cirujana», «Administradora»… (si difiere del rol)
            $t->string('horario', 30)->nullable()->after('cargo');   // L–V 9–18
            $t->timestamp('avisos_leidos_at')->nullable()->after('horario');
        });

        // Lotes de inventario (FEFO: primero en vencer, primero en salir)
        Schema::create('lotes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('producto_id')->constrained()->cascadeOnDelete();
            $t->string('codigo', 30);
            $t->date('vence_en')->nullable();
            $t->integer('cantidad')->default(0);
            $t->timestamps();
            $t->unique(['producto_id', 'codigo']);
        });

        Schema::table('movimientos_stock', function (Blueprint $t) {
            $t->foreignId('lote_id')->nullable()->after('producto_id')->constrained('lotes')->nullOnDelete();
        });

        Schema::table('orden_compra_items', function (Blueprint $t) {
            $t->string('lote', 30)->nullable();
            $t->date('vence_en')->nullable();
        });

        Schema::table('pedidos', function (Blueprint $t) {
            $t->decimal('descuento', 10, 2)->default(0)->after('subtotal'); // descuento del plan de salud
        });

        Schema::table('campanas', function (Blueprint $t) {
            $t->string('clave', 30)->nullable()->after('id'); // segmento: vacunas | senior | peluqueria
            $t->unsignedInteger('enviados')->default(0)->after('alcance');
        });

        // Fotos, videos y estudios (teleconsulta, laboratorio)
        Schema::create('adjuntos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mascota_id')->constrained()->cascadeOnDelete();
            $t->foreignId('cita_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('orden_laboratorio_id')->nullable()->constrained('ordenes_laboratorio')->nullOnDelete();
            $t->string('tipo', 20)->default('foto'); // foto | video | radiografia | ecografia | documento
            $t->string('nombre');
            $t->string('path');
            $t->string('mime', 100);
            $t->unsignedInteger('bytes');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('adjuntos');
        Schema::table('campanas', fn (Blueprint $t) => $t->dropColumn(['clave', 'enviados']));
        Schema::table('pedidos', fn (Blueprint $t) => $t->dropColumn('descuento'));
        Schema::table('orden_compra_items', fn (Blueprint $t) => $t->dropColumn(['lote', 'vence_en']));
        Schema::table('movimientos_stock', fn (Blueprint $t) => $t->dropConstrainedForeignId('lote_id'));
        Schema::dropIfExists('lotes');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['cargo', 'horario', 'avisos_leidos_at']));
    }
};
