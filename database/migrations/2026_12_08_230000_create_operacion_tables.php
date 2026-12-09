<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $t) {
            $t->boolean('en_tienda')->default(true)->after('activo'); // false = insumo clínico (no se vende en el portal)
        });

        Schema::table('vacunas', function (Blueprint $t) {
            $t->date('recordatorio_enviado_en')->nullable()->after('lote');
        });

        Schema::create('recetas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mascota_id')->constrained()->cascadeOnDelete();
            $t->foreignId('veterinario_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('medicamento');
            $t->text('indicaciones');
            $t->date('emitida_en');
            $t->timestamp('anulada_at')->nullable();
            $t->timestamps();
        });

        // ── Operación diaria ─────────────────────────────────
        Schema::create('emergencias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mascota_id')->constrained()->cascadeOnDelete();
            $t->foreignId('sucursal_id')->nullable()->constrained('sucursales');
            $t->unsignedTinyInteger('nivel'); // 0 rojo · 1 amarillo · 2 verde
            $t->string('motivo');
            $t->string('signos')->nullable();
            $t->dateTime('llegada_at');
            $t->foreignId('veterinario_id')->nullable()->constrained('users')->nullOnDelete();
            $t->dateTime('atendida_at')->nullable();
            $t->timestamps();
        });

        Schema::create('facturas', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 20)->unique(); // F-2318
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('mascota_id')->nullable()->constrained()->nullOnDelete();
            $t->date('emitida_en');
            $t->date('vence_en');
            $t->decimal('subtotal', 10, 2);
            $t->decimal('igv', 10, 2);
            $t->decimal('total', 10, 2);
            $t->timestamp('pagada_at')->nullable();
            $t->timestamps();
        });

        Schema::create('factura_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('factura_id')->constrained()->cascadeOnDelete();
            $t->string('descripcion');
            $t->decimal('monto', 10, 2); // sin IGV
        });

        Schema::create('planes', function (Blueprint $t) {
            $t->id();
            $t->string('nombre');
            $t->string('slug')->unique();
            $t->string('para');
            $t->decimal('precio', 10, 2);
            $t->json('beneficios');
            $t->json('incluye'); // servicio => cantidad al año
            $t->boolean('popular')->default(false);
            $t->timestamps();
        });

        Schema::create('suscripciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('plan_id')->constrained('planes');
            $t->foreignId('mascota_id')->constrained()->cascadeOnDelete();
            $t->string('estado', 15)->default('activa'); // activa | cancelada
            $t->date('inicio');
            $t->date('proximo_cobro');
            $t->timestamp('cancelada_at')->nullable();
            $t->timestamps();
        });

        Schema::create('comprobantes', function (Blueprint $t) {
            $t->id();
            $t->string('tipo', 10); // boleta | factura
            $t->string('serie', 4);
            $t->unsignedInteger('numero');
            $t->string('cliente_nombre');
            $t->string('cliente_documento', 20); // DNI 41239876 · RUC 20601234567
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('factura_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('pedido_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('suscripcion_id')->nullable()->constrained('suscripciones')->nullOnDelete();
            $t->string('concepto');
            $t->decimal('subtotal', 10, 2);
            $t->decimal('igv', 10, 2);
            $t->decimal('total', 10, 2);
            $t->string('estado_sunat', 15)->default('pendiente');
            $t->string('sunat_mensaje')->nullable();
            $t->longText('xml')->nullable();
            $t->longText('cdr')->nullable();
            $t->timestamp('enviado_at')->nullable();
            $t->timestamps();
            $t->unique(['serie', 'numero']);
        });

        Schema::create('comprobante_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('comprobante_id')->constrained()->cascadeOnDelete();
            $t->string('descripcion');
            $t->unsignedInteger('cantidad');
            $t->decimal('precio_unitario', 10, 2); // con IGV
            $t->decimal('total', 10, 2);
        });

        Schema::create('cajas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sucursal_id')->constrained('sucursales');
            $t->foreignId('abierta_por')->constrained('users');
            $t->dateTime('abierta_at');
            $t->decimal('monto_apertura', 10, 2);
            $t->foreignId('cerrada_por')->nullable()->constrained('users');
            $t->dateTime('cerrada_at')->nullable();
            $t->decimal('monto_cierre', 10, 2)->nullable();
            $t->timestamps();
        });

        Schema::create('movimientos_caja', function (Blueprint $t) {
            $t->id();
            $t->foreignId('caja_id')->constrained()->cascadeOnDelete();
            $t->string('descripcion');
            $t->string('metodo', 15);
            $t->decimal('monto', 10, 2); // negativo = egreso
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('comprobante_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('pagos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('factura_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('pedido_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('suscripcion_id')->nullable()->constrained('suscripciones')->nullOnDelete();
            $t->foreignId('comprobante_id')->nullable()->constrained()->nullOnDelete();
            $t->string('metodo', 15);
            $t->decimal('monto', 10, 2);
            $t->string('referencia')->nullable(); // id de la pasarela
            $t->timestamps();
        });

        // ── Clínica ──────────────────────────────────────────
        Schema::create('hospitalizaciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mascota_id')->constrained()->cascadeOnDelete();
            $t->string('jaula', 10);
            $t->string('diagnostico');
            $t->string('estado', 15); // estable | critico | observacion
            $t->decimal('temperatura', 4, 1)->nullable();
            $t->unsignedSmallInteger('frecuencia_cardiaca')->nullable();
            $t->string('medicacion')->nullable();
            $t->time('medicacion_hora')->nullable();
            $t->dateTime('ingreso_at');
            $t->dateTime('alta_at')->nullable();
            $t->timestamps();
        });

        Schema::create('cirugias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mascota_id')->constrained()->cascadeOnDelete();
            $t->foreignId('cirujano_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('procedimiento');
            $t->string('sala', 40);
            $t->dateTime('inicio');
            $t->text('anestesia');
            $t->json('checklist');
            $t->timestamps();
        });

        Schema::create('ordenes_laboratorio', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 12)->unique();
            $t->foreignId('mascota_id')->constrained()->cascadeOnDelete();
            $t->foreignId('solicitado_por')->nullable()->constrained('users')->nullOnDelete();
            $t->string('examen');
            $t->string('estado', 15)->default('en_proceso'); // en_proceso | listo
            $t->dateTime('resultado_estimado_at')->nullable();
            $t->json('resultados')->nullable(); // [[parámetro, valor, referencia, alerta 0|1|2]]
            $t->timestamp('adjuntado_at')->nullable();
            $t->timestamps();
        });

        Schema::create('certificados', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 12)->unique();
            $t->string('tipo', 20);
            $t->foreignId('mascota_id')->constrained()->cascadeOnDelete();
            $t->foreignId('firmado_por')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('firmado_at')->nullable();
            $t->string('firma')->nullable();
            $t->timestamps();
        });

        // ── Clientes y servicios ─────────────────────────────
        Schema::create('conversaciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->unsignedInteger('no_leidos_clinica')->default(0);
            $t->unsignedInteger('no_leidos_cliente')->default(0);
            $t->timestamp('ultimo_mensaje_at')->nullable();
            $t->timestamps();
        });

        Schema::create('mensajes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('conversacion_id')->constrained('conversaciones')->cascadeOnDelete();
            $t->boolean('desde_cliente');
            $t->text('cuerpo');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('canal', 15)->default('whatsapp'); // whatsapp | portal
            $t->timestamps();
        });

        Schema::create('campanas', function (Blueprint $t) {
            $t->id();
            $t->string('nombre');
            $t->string('segmento');
            $t->string('canal', 30);
            $t->unsignedInteger('alcance');
            $t->timestamp('enviada_at')->nullable();
            $t->timestamps();
        });

        Schema::create('turnos_estetica', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mascota_id')->constrained()->cascadeOnDelete();
            $t->string('servicio');
            $t->dateTime('inicio');
            $t->unsignedTinyInteger('etapa')->default(0); // 0 Recibido · 1 En baño · 2 Listo · 3 Entregado
            $t->timestamps();
        });

        Schema::create('estancias_guarderia', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mascota_id')->constrained()->cascadeOnDelete();
            $t->date('desde');
            $t->date('hasta');
            $t->string('nota')->nullable();
            $t->timestamps();
        });

        // ── Operación ────────────────────────────────────────
        Schema::create('proveedores', function (Blueprint $t) {
            $t->id();
            $t->string('nombre');
            $t->string('ruc', 11)->nullable();
            $t->timestamps();
        });

        Schema::create('ordenes_compra', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 12)->unique();
            $t->foreignId('proveedor_id')->constrained('proveedores');
            $t->decimal('total', 10, 2);
            $t->date('entrega_en');
            $t->string('estado', 15)->default('enviada'); // enviada | en_camino | recibida
            $t->timestamp('recibida_at')->nullable();
            $t->timestamps();
        });

        Schema::create('orden_compra_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('orden_compra_id')->constrained('ordenes_compra')->cascadeOnDelete();
            $t->foreignId('producto_id')->nullable()->constrained()->nullOnDelete();
            $t->string('descripcion');
            $t->unsignedInteger('cantidad');
            $t->decimal('costo', 10, 2);
        });

        Schema::create('movimientos_stock', function (Blueprint $t) {
            $t->id();
            $t->foreignId('producto_id')->constrained()->cascadeOnDelete();
            $t->integer('cantidad'); // negativo = salida
            $t->string('motivo');
            $t->string('referencia')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('gastos', function (Blueprint $t) {
            $t->id();
            $t->string('concepto');
            $t->string('proveedor');
            $t->string('categoria', 30);
            $t->date('vence_en');
            $t->decimal('monto', 10, 2);
            $t->timestamp('pagado_at')->nullable();
            $t->timestamps();
        });

        Schema::create('ajustes', function (Blueprint $t) {
            $t->string('clave')->primary();
            $t->json('valor');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['ajustes', 'gastos', 'movimientos_stock', 'orden_compra_items', 'ordenes_compra', 'proveedores', 'estancias_guarderia', 'turnos_estetica', 'campanas', 'mensajes', 'conversaciones', 'certificados', 'ordenes_laboratorio', 'cirugias', 'hospitalizaciones', 'pagos', 'movimientos_caja', 'cajas', 'comprobante_items', 'comprobantes', 'suscripciones', 'planes', 'factura_items', 'facturas', 'emergencias', 'recetas'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('vacunas', fn (Blueprint $t) => $t->dropColumn('recordatorio_enviado_en'));
        Schema::table('productos', fn (Blueprint $t) => $t->dropColumn('en_tienda'));
    }
};
