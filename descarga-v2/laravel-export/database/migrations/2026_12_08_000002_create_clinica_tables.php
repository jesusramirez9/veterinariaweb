<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sucursales', function (Blueprint $t) {
            $t->id();
            $t->string('nombre');
            $t->string('direccion');
            $t->string('horario');
            $t->timestamps();
        });

        Schema::create('servicios', function (Blueprint $t) {
            $t->id();
            $t->string('nombre');
            $t->string('detalle')->nullable();
            $t->unsignedSmallInteger('duracion_min')->default(30);
            $t->decimal('precio', 10, 2);
            $t->boolean('es_teleconsulta')->default(false);
            $t->boolean('activo')->default(true);
            $t->timestamps();
        });

        Schema::create('mascotas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('codigo', 12)->nullable()->unique();
            $t->string('nombre');
            $t->string('especie', 20);
            $t->string('raza')->nullable();
            $t->string('sexo', 10)->nullable();
            $t->date('nacimiento')->nullable();
            $t->decimal('peso_kg', 6, 2)->nullable();
            $t->string('microchip', 20)->nullable();
            $t->string('alergias')->nullable();
            $t->string('foto_path')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('vacunas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mascota_id')->constrained()->cascadeOnDelete();
            $t->string('nombre');
            $t->date('aplicada_en');
            $t->date('refuerzo_en')->nullable();
            $t->string('lote')->nullable();
            $t->timestamps();
        });

        Schema::create('consultas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mascota_id')->constrained()->cascadeOnDelete();
            $t->foreignId('veterinario_id')->nullable()->constrained('users')->nullOnDelete();
            $t->date('fecha');
            $t->string('motivo');
            $t->text('nota');
            $t->text('tratamiento')->nullable();
            $t->timestamps();
        });

        Schema::create('citas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mascota_id')->constrained()->cascadeOnDelete();
            $t->foreignId('servicio_id')->constrained();
            $t->foreignId('sucursal_id')->nullable()->constrained('sucursales'); // null = teleconsulta
            $t->foreignId('veterinario_id')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('inicio');
            $t->unsignedSmallInteger('duracion_min')->default(30);
            $t->string('estado', 20)->default('pendiente');
            $t->string('canal', 20)->default('recepcion'); // recepcion | web | whatsapp
            $t->text('motivo')->nullable();
            $t->timestamps();
            $t->index(['inicio', 'sucursal_id']);
        });

        Schema::create('productos', function (Blueprint $t) {
            $t->id();
            $t->string('nombre');
            $t->string('slug')->unique();
            $t->string('categoria', 40);
            $t->decimal('precio', 10, 2);
            $t->integer('stock')->default(0);
            $t->integer('stock_minimo')->default(0);
            $t->string('lote')->nullable();
            $t->date('vence_en')->nullable();
            $t->text('descripcion')->nullable();
            $t->string('foto_path')->nullable();
            $t->boolean('activo')->default(true);
            $t->timestamps();
        });

        Schema::create('pedidos', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 20)->unique();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // null = invitado
            $t->string('cliente_nombre');
            $t->string('cliente_documento', 12);
            $t->string('cliente_telefono', 20);
            $t->string('cliente_email');
            $t->string('entrega', 10); // recojo | delivery
            $t->foreignId('sucursal_id')->nullable()->constrained('sucursales');
            $t->string('direccion')->nullable();
            $t->string('metodo_pago', 20);
            $t->string('comprobante_tipo', 10); // boleta | factura
            $t->string('ruc', 11)->nullable();
            $t->string('razon_social')->nullable();
            $t->decimal('subtotal', 10, 2);
            $t->decimal('envio', 10, 2)->default(0);
            $t->decimal('total', 10, 2);
            $t->string('estado', 20)->default('recibido');
            $t->timestamps();
        });

        Schema::create('pedido_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pedido_id')->constrained()->cascadeOnDelete();
            $t->foreignId('producto_id')->constrained();
            $t->string('nombre');
            $t->decimal('precio', 10, 2);
            $t->unsignedInteger('cantidad');
        });

        Schema::create('reclamaciones', function (Blueprint $t) {
            $t->id();
            $t->string('numero', 20)->unique();
            $t->string('nombre');
            $t->string('documento', 12);
            $t->string('domicilio');
            $t->string('telefono', 20);
            $t->string('email');
            $t->string('apoderado')->nullable();
            $t->string('bien', 10); // producto | servicio
            $t->string('descripcion_bien');
            $t->decimal('monto', 10, 2)->nullable();
            $t->string('tipo', 10); // reclamo | queja
            $t->text('detalle');
            $t->text('pedido');
            $t->timestamp('respondida_en')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['reclamaciones', 'pedido_items', 'pedidos', 'productos', 'citas', 'consultas', 'vacunas', 'mascotas', 'servicios', 'sucursales'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
