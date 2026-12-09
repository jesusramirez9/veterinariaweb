<?php

namespace Database\Seeders;

use App\Enums\EstadoCompra;
use App\Enums\EstadoHospitalizacion;
use App\Enums\EstadoPedido;
use App\Enums\EstadoSunat;
use App\Enums\NivelTriaje;
use App\Enums\TipoCertificado;
use App\Models\Ajuste;
use App\Models\Caja;
use App\Models\Campana;
use App\Models\Certificado;
use App\Models\Cirugia;
use App\Models\Comprobante;
use App\Models\Emergencia;
use App\Models\EstanciaGuarderia;
use App\Models\Factura;
use App\Models\Gasto;
use App\Models\Hospitalizacion;
use App\Models\Mascota;
use App\Models\OrdenCompra;
use App\Models\OrdenLaboratorio;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\Plan;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Sucursal;
use App\Models\TurnoEstetica;
use App\Models\User;
use App\Support\XmlComprobante;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Datos demo de los módulos del panel y del portal (diseño Panel Veterinario v2 / Portal Cliente v2).
 * Las fechas son relativas a hoy para que la demo se vea igual cualquier día.
 */
class OperacionSeeder extends Seeder
{
    public function run(): void
    {
        $hoy = CarbonImmutable::today();
        $centro = Sucursal::where('nombre', 'Centro')->firstOrFail();
        $laura = User::where('email', 'laura@huellas.vet')->firstOrFail();
        $ruiz = User::where('email', 'andres@huellas.vet')->firstOrFail();
        $carla = User::where('email', 'carla@huellas.vet')->firstOrFail();
        $ana = User::where('email', 'ana.torres@mail.com')->firstOrFail();
        $carla->update(['sucursal_id' => $centro->id, 'horario' => 'L–V 8–16']);

        $laura->update(['cmvp' => '4521', 'cargo' => 'Administradora', 'horario' => 'L–V 9–18']);
        $ruiz->update(['cmvp' => '3870', 'horario' => 'L–S 9–15']);
        $paz = User::create(['name' => 'Dra. Sofía Paz', 'email' => 'sofia@huellas.vet', 'password' => 'password', 'cmvp' => '5102', 'cargo' => 'Cirujana', 'horario' => 'M–S 10–19', 'email_verified_at' => now(), 'sucursal_id' => $centro->id]);
        $paz->assignRole('Veterinario');
        $diego = User::create(['name' => 'Diego Lara', 'email' => 'diego@huellas.vet', 'password' => 'password', 'horario' => 'L–D 14–22', 'email_verified_at' => now(), 'sucursal_id' => $centro->id]);
        $diego->assignRole('Auxiliar');

        // ── Clientes y mascotas ─────────────────────────────────
        foreach ([
            ['Jorge Salas', 'jsalas@mail.com', '09876543', '987 332 100'],
            ['Marta Díaz', 'marta.diaz@mail.com', '40871234', '987 778 812'],
            ['Pablo Rey', 'pablo.rey@mail.com', '44120987', '987 901 244'],
            ['Lucía Ortega', 'lortega@mail.com', '42339011', '987 665 422'],
            ['Valeria Flores', 'valeria.flores@mail.com', '46712093', '987 220 518'],
            ['Carlos Huamán', 'carlos.huaman@mail.com', '43398120', '987 441 907'],
            ['Rosa Quispe', 'rosa.quispe@mail.com', '41239870', '987 518 336'],
        ] as [$n, $e, $d, $t]) {
            User::create(['name' => $n, 'email' => $e, 'password' => 'password', 'document' => $d, 'phone' => $t, 'marketing_opt_in' => true, 'email_verified_at' => now()]);
        }

        $cliente = fn (string $nombre): User => User::where('name', $nombre)->firstOrFail();
        $pet = fn (string $nombre): Mascota => Mascota::where('nombre', $nombre)->firstOrFail();
        $factura = fn (string $codigo): Factura => Factura::where('codigo', $codigo)->firstOrFail();
        foreach ([
            ['Milo', 'Jorge Salas', 'P-0187', 'Gato', 'Europeo común', 'Macho', 2, 4.1, '985112004998712', null],
            ['Copo', 'Jorge Salas', 'P-0251', 'Conejo', 'Mini Lop', 'Hembra', 3, 1.8, null, null],
            ['Rocco', 'Marta Díaz', 'P-0203', 'Perro', 'Bulldog francés', 'Macho', 6, 12.9, '985112004120044', 'Pollo (alimentaria)'],
            ['Lola', 'Marta Díaz', 'P-0262', 'Perro', 'Shih Tzu', 'Hembra', 5, 6.2, null, null],
            ['Kiwi', 'Pablo Rey', 'P-0230', 'Ave', 'Periquito', 'Macho', 1, 0.04, null, null],
            ['Thor', 'Pablo Rey', 'P-0268', 'Perro', 'Pastor alemán', 'Macho', 4, 34.0, null, null],
            ['Toby', 'Lucía Ortega', 'P-0244', 'Perro', 'Beagle', 'Macho', 11, 15.2, '985112004332901', 'AINEs'],
            ['Kira', 'Lucía Ortega', 'P-0270', 'Perro', 'Mestizo', 'Hembra', 3, 18.5, null, null],
            ['Bruno', 'Valeria Flores', 'P-0275', 'Perro', 'Labrador', 'Macho', 5, 31.0, null, null],
            ['Simba', 'Valeria Flores', 'P-0276', 'Perro', 'Pomerania', 'Macho', 2, 3.1, null, null],
            ['Pelusa', 'Carlos Huamán', 'P-0281', 'Gato', 'Persa', 'Hembra', 7, 4.4, null, null],
            ['Mía', 'Carlos Huamán', 'P-0282', 'Perro', 'Schnauzer', 'Hembra', 4, 7.8, null, null],
            ['Max', 'Rosa Quispe', 'P-0290', 'Perro', 'Beagle', 'Macho', 3, 11.4, null, null],
            ['Nube', 'Rosa Quispe', 'P-0291', 'Gato', 'Angora', 'Hembra', 6, 3.9, null, null],
        ] as [$n, $duenio, $cod, $esp, $raza, $sexo, $anios, $peso, $chip, $alergia]) {
            Mascota::create(['user_id' => $cliente($duenio)->id, 'codigo' => $cod, 'nombre' => $n, 'especie' => $esp, 'raza' => $raza, 'sexo' => $sexo, 'nacimiento' => $hoy->subYears($anios)->subMonths(2), 'peso_kg' => $peso, 'microchip' => $chip, 'alergias' => $alergia]);
        }

        $pet('Toby')->recetas()->create(['veterinario_id' => $ruiz->id, 'medicamento' => 'Meloxicam 1.5 mg/ml', 'indicaciones' => '0.1 mg/kg SC cada 24 h durante 3 días', 'emitida_en' => $hoy]);
        $pet('Luna')->recetas()->create(['veterinario_id' => $ruiz->id, 'medicamento' => 'Otomax gotas óticas', 'indicaciones' => '4 gotas en oído derecho cada 12 h durante 7 días', 'emitida_en' => $hoy->subMonths(3)]);

        // ── Emergencias ─────────────────────────────────────────
        foreach ([
            ['Bruno', NivelTriaje::Rojo, 'Atropellado, sangrado en pata trasera izquierda', '14:38', 'FC 168 · mucosas pálidas'],
            ['Pelusa', NivelTriaje::Amarillo, 'Vómitos repetidos y letargo desde ayer', '14:20', 'T 39.6 °C'],
            ['Max', NivelTriaje::Amarillo, 'Ingirió chocolate hace 1 hora', '14:31', 'FC 140 · agitado'],
            ['Kira', NivelTriaje::Verde, 'Cojera leve tras paseo', '14:05', 'Estable'],
        ] as [$p, $nivel, $motivo, $hora, $signos]) {
            Emergencia::create(['mascota_id' => $pet($p)->id, 'sucursal_id' => $centro->id, 'nivel' => $nivel, 'motivo' => $motivo, 'signos' => $signos, 'llegada_at' => $hoy->setTimeFromTimeString($hora)]);
        }

        // ── Facturación (cuentas por cobrar) ────────────────────
        foreach ([
            ['F-2314', 'Pablo Rey', 'Kiwi', 39, true, [['Revisión aviar', 380]]],
            ['F-2315', 'Jorge Salas', 'Milo', 10, false, [['Esterilización felina', 1800], ['Collar isabelino', 150]]],
            ['F-2316', $ana, 'Luna', 6, true, [['Consulta general', 450], ['Vacuna séxtuple', 520]]],
            ['F-2317', 'Lucía Ortega', 'Toby', 1, true, [['Hospitalización (1 día)', 1400], ['Fluidoterapia', 380], ['Perfil bioquímico', 890]]],
            ['F-2318', 'Marta Díaz', 'Rocco', 0, false, [['Consulta dermatológica', 650], ['Citología de piel', 420], ['Apoquel 16 mg × 20', 1180]]],
            // Pagos pendientes de Ana en el portal
            ['F-2311', $ana, 'Luna', 15, false, [['Consulta a domicilio', 127.12]]],
            ['F-2320', $ana, 'Nala', 0, false, [['Radiografía de tórax', 152.54]]],
        ] as [$cod, $titular, $mascota, $dias, $pagada, $lineas]) {
            $u = $titular instanceof User ? $titular : $cliente($titular);
            $emitida = $hoy->subDays($dias);
            Factura::crearConLineas([
                'codigo' => $cod, 'user_id' => $u->id, 'mascota_id' => $pet($mascota)->id,
                'emitida_en' => $emitida, 'vence_en' => $emitida->addDays(7), 'pagada_at' => $pagada ? $emitida->setTime(12, 0) : null,
            ], $lineas);
        }

        // ── Comprobantes SUNAT ──────────────────────────────────
        $comp = function (string $folio, string $cliente, string $doc, string $concepto, float $total, EstadoSunat $estado, CarbonImmutable $fecha, array $rel = [], ?array $items = null): Comprobante {
            [$serie, $num] = explode('-', $folio);
            $sub = round($total / 1.18, 2);
            $c = Comprobante::create([...$rel, 'tipo' => $serie[0] === 'F' ? 'factura' : 'boleta', 'serie' => $serie, 'numero' => (int) $num, 'cliente_nombre' => $cliente, 'cliente_documento' => $doc, 'concepto' => $concepto, 'subtotal' => $sub, 'igv' => $total - $sub, 'total' => $total, 'estado_sunat' => $estado, 'sunat_mensaje' => $estado === EstadoSunat::Rechazado ? 'El número de documento del adquiriente no es válido.' : null, 'created_at' => $fecha, 'updated_at' => $fecha]);
            foreach ($items ?? [[$concepto, 1, $total]] as [$d, $q, $p]) {
                $c->items()->create(['descripcion' => $d, 'cantidad' => $q, 'precio_unitario' => $p, 'total' => round($q * $p, 2)]);
            }
            $c->load('items');
            $c->update(['xml' => XmlComprobante::generar($c), 'enviado_at' => $estado === EstadoSunat::Pendiente ? null : $fecha]);
            if ($estado === EstadoSunat::Aceptado) {
                $c->update(['cdr' => '<?xml version="1.0" encoding="UTF-8"?><ApplicationResponse><ResponseCode>0</ResponseCode><Description>Aceptado (SIMULADO)</Description></ApplicationResponse>', 'sunat_mensaje' => 'La '.$c->tipoLabel().' '.$c->folio().' ha sido aceptada.']);
            }

            return $c;
        };

        $pedido1 = $this->pedido($ana, 'P-10482', $hoy->subDays(3), [['Alimento renal 2 kg', 1], ['Snacks dentales × 7', 1]], EstadoPedido::Entregado, 'Yape');
        $pedido2 = $this->pedido($ana, 'P-10391', $hoy->subDays(20), [['Arena aglomerante 10 kg', 1]], EstadoPedido::Entregado, 'Tarjeta');

        $comp('B001-0419', $ana->name, 'DNI 41239876', 'Chequeo senior · Nala', 320, EstadoSunat::Aceptado, $hoy->subDays(23), ['user_id' => $ana->id]);
        $comp('B001-0431', $ana->name, 'DNI 41239876', 'Pedido P-10391', 45, EstadoSunat::Aceptado, $hoy->subDays(20), ['user_id' => $ana->id, 'pedido_id' => $pedido2->id], [['Arena aglomerante 10 kg', 1, 45]]);
        $comp('B001-0476', $ana->name, 'DNI 41239876', 'Consulta y vacuna · Luna', 1144.60, EstadoSunat::Aceptado, $hoy->subDays(6), ['user_id' => $ana->id, 'factura_id' => $factura('F-2316')->id], [['Consulta general', 1, 531], ['Vacuna séxtuple', 1, 613.6]]);
        $comp('B001-0481', 'Jorge Salas', 'DNI 09876543', 'Esterilización felina · Milo', 2301, EstadoSunat::Rechazado, $hoy->subDays(1), ['user_id' => $cliente('Jorge Salas')->id]);
        $comp('F001-0126', 'Clínica Canina del Sur E.I.R.L.', 'RUC 20554433221', 'Venta de insumos', 2950, EstadoSunat::Aceptado, $hoy->subDays(1)->setTime(17, 10));
        $b482 = $comp('B001-0482', 'Rosa Quispe', 'DNI 41239876', 'Venta tienda', 168.5, EstadoSunat::Aceptado, $hoy->setTime(10, 15), ['user_id' => $cliente('Rosa Quispe')->id], [['Alimento renal 2 kg', 1, 129], ['Pipeta antipulgas perro 10–20 kg', 1, 39.5]]);
        $b483 = $comp('B001-0483', 'Venta mostrador', 'DNI 70412398', 'Venta tienda', 64, EstadoSunat::Aceptado, $hoy->setTime(13, 52));
        $comp('B001-0484', 'Venta mostrador', 'DNI 45871236', 'Venta tienda', 64, EstadoSunat::Pendiente, $hoy->setTime(14, 10));
        $comp('B001-0485', $ana->name, 'DNI 41239876', 'Pedido P-10482', 153.5, EstadoSunat::Aceptado, $hoy->subDays(3), ['user_id' => $ana->id, 'pedido_id' => $pedido1->id], [['Alimento renal 2 kg', 1, 129], ['Snacks dentales × 7', 1, 24.5]]);
        $comp('F001-0127', 'Albergue Patitas S.A.C.', 'RUC 20601234567', 'Campaña de vacunación', 1416, EstadoSunat::Pendiente, $hoy->setTime(14, 25));

        Pago::create(['user_id' => $ana->id, 'pedido_id' => $pedido1->id, 'metodo' => 'Yape', 'monto' => 153.5]);
        Pago::create(['user_id' => $ana->id, 'factura_id' => $factura('F-2316')->id, 'metodo' => 'Tarjeta', 'monto' => 1144.6]);

        // ── Caja del día ────────────────────────────────────────
        $caja = Caja::create(['sucursal_id' => $centro->id, 'abierta_por' => $carla->id, 'abierta_at' => $hoy->setTime(9, 1), 'monto_apertura' => 300]);
        foreach ([
            ['09:01', 'Apertura de caja', 'Efectivo', 300, null],
            ['09:40', 'F-2316 · Ana Torres', 'Tarjeta', 1144.6, null],
            ['10:15', 'Boleta B001-0482 · venta tienda', 'Yape', 168.5, $b482->id],
            ['11:30', 'Compra de bidones de agua', 'Efectivo', -42, null],
            ['12:05', 'F-2317 · Lucía Ortega', 'Transferencia', 3150.6, null],
            ['13:15', 'F-2319 · consulta', 'Yape', 450, null],
            ['13:52', 'Boleta B001-0483 · venta tienda', 'Plin', 64, $b483->id],
        ] as [$h, $d, $met, $monto, $cid]) {
            $t = $hoy->setTimeFromTimeString($h);
            $caja->movimientos()->create(['descripcion' => $d, 'metodo' => $met, 'monto' => $monto, 'user_id' => $carla->id, 'comprobante_id' => $cid, 'created_at' => $t, 'updated_at' => $t]);
        }

        // ── Hospitalización ─────────────────────────────────────
        foreach ([
            ['1', 'Milo', 'Post-esterilización, recuperación', EstadoHospitalizacion::Estable, 38.4, 160, 'Buprenorfina 0.02 mg/kg', '16:00', $hoy->subDay()->setTime(17, 0)],
            ['2', 'Toby', 'Insuficiencia renal crónica, descompensado', EstadoHospitalizacion::Critico, 37.6, 118, 'Meloxicam SC', '14:00', $hoy->subDay()->setTime(11, 30)],
            ['4', 'Copo', 'Pre-quirúrgico, ayuno', EstadoHospitalizacion::Observacion, 39.1, 210, null, null, $hoy->setTime(8, 0)],
        ] as [$jaula, $p, $dx, $estado, $temp, $fc, $med, $medHora, $ingreso]) {
            Hospitalizacion::create(['mascota_id' => $pet($p)->id, 'jaula' => $jaula, 'diagnostico' => $dx, 'estado' => $estado, 'temperatura' => $temp, 'frecuencia_cardiaca' => $fc, 'medicacion' => $med, 'medicacion_hora' => $medHora, 'ingreso_at' => $ingreso]);
        }

        // ── Cirugías ────────────────────────────────────────────
        foreach ([
            ['Copo', $paz, 'Ovariohisterectomía', 'Quirófano', $hoy->setTime(15, 0), 'Premedicación midazolam + butorfanol; inducción con propofol; mantenimiento con isoflurano.', [true, true, false, true]],
            ['Nala', $laura, 'Profilaxis dental', 'Quirófano', $hoy->addDay()->setTime(9, 0), 'Dexmedetomidina + ketamina IM; isoflurano con mascarilla.', [true, false, false, false]],
            ['Toby', $paz, 'Extirpación de masa cutánea', 'Quirófano', $hoy->addDays(2)->setTime(10, 30), 'Protocolo para paciente renal: fluidoterapia previa y propofol a dosis reducida.', [true, true, true, true]],
        ] as [$p, $cirujano, $proc, $sala, $inicio, $anes, $check]) {
            Cirugia::create(['mascota_id' => $pet($p)->id, 'cirujano_id' => $cirujano->id, 'procedimiento' => $proc, 'sala' => $sala, 'inicio' => $inicio, 'anestesia' => $anes, 'checklist' => $check]);
        }

        // ── Laboratorio ─────────────────────────────────────────
        foreach ([
            ['L-0909', 'Kiwi', $laura, 'Coproparasitológico', 39, null, [['Huevos de parásitos', 'No se observan', 'Negativo', 0], ['Ooquistes', 'No se observan', 'Negativo', 0]]],
            ['L-0912', 'Toby', $ruiz, 'Perfil bioquímico renal', 1, null, [['Creatinina', '3.8 mg/dL', '0.5–1.5', 2], ['Urea (BUN)', '92 mg/dL', '7–27', 2], ['Fósforo', '7.1 mg/dL', '2.5–6.8', 1], ['Glucosa', '98 mg/dL', '70–143', 0], ['Albúmina', '2.9 g/dL', '2.3–4.0', 0]]],
            ['L-0913', 'Rocco', $ruiz, 'Hemograma completo', 0, null, [['Hematocrito', '44 %', '37–55', 0], ['Leucocitos', '17.2 ×10³/µL', '6–17', 1], ['Eosinófilos', '1.6 ×10³/µL', '0.1–1.2', 1], ['Plaquetas', '310 ×10³/µL', '200–500', 0]]],
            ['L-0914', 'Rocco', $ruiz, 'Citología de piel', 0, $hoy->setTime(18, 0), null],
            ['L-0915', 'Nala', $laura, 'Radiografía de tórax', 0, $hoy->addDay()->setTime(10, 0), null],
        ] as [$cod, $p, $por, $examen, $dias, $eta, $res]) {
            $f = $hoy->subDays($dias)->setTime(9, 0);
            OrdenLaboratorio::create(['codigo' => $cod, 'mascota_id' => $pet($p)->id, 'solicitado_por' => $por->id, 'examen' => $examen, 'estado' => $res ? 'listo' : 'en_proceso', 'resultado_estimado_at' => $eta, 'resultados' => $res, 'created_at' => $f, 'updated_at' => $f]);
        }

        // ── Certificados ────────────────────────────────────────
        foreach ([
            [TipoCertificado::Microchip, 'Toby', 18, true],
            [TipoCertificado::Vacunacion, 'Milo', 10, true],
            [TipoCertificado::Viaje, 'Luna', 3, true],
            [TipoCertificado::Quirurgico, 'Copo', 0, false],
        ] as [$tipo, $p, $dias, $firmado]) {
            $f = $hoy->subDays($dias)->setTime(10, 0);
            Certificado::create(['tipo' => $tipo, 'mascota_id' => $pet($p)->id, 'firmado_por' => $firmado ? $laura->id : null, 'firmado_at' => $firmado ? $f : null, 'firma' => $firmado ? hash('sha256', $p.$dias) : null, 'created_at' => $f, 'updated_at' => $f]);
        }

        // ── Mensajería ──────────────────────────────────────────
        $chat = function (User $u, array $mensajes, int $noLeidosClinica = 0, int $noLeidosCliente = 0) use ($carla): void {
            $c = $u->conversacionConClinica();
            foreach ($mensajes as [$desdeCliente, $texto, $cuando]) {
                $c->mensajes()->create(['desde_cliente' => $desdeCliente, 'cuerpo' => $texto, 'user_id' => $desdeCliente ? $u->id : $carla->id, 'created_at' => $cuando, 'updated_at' => $cuando]);
            }
            $c->update(['no_leidos_clinica' => $noLeidosClinica, 'no_leidos_cliente' => $noLeidosCliente, 'ultimo_mensaje_at' => end($mensajes)[2]]);
        };
        $chat($cliente('Rosa Quispe'), [[true, 'Hola, Max se comió una barra de chocolate, ¿qué hago?', $hoy->setTime(14, 29)], [false, 'Tráigalo de inmediato, ya lo esperamos en emergencias.', $hoy->setTime(14, 30)], [true, 'Ya llegamos', $hoy->setTime(14, 41)]], 2);
        $chat($ana, [[false, 'Hola Ana, le recordamos que la vacuna séxtuple de Luna vence el 12 de diciembre.', $hoy->setTime(10, 0)], [true, 'Gracias, ¿puedo ir el viernes en la mañana?', $hoy->setTime(13, 10)], [false, 'Claro, le reservamos el viernes 11 a las 09:30 junto con la limpieza dental.', $hoy->setTime(13, 25)]], 0, 1);
        $chat($cliente('Jorge Salas'), [[true, '¿Cómo sigue Milo? ¿Ya lo puedo recoger?', $hoy->setTime(12, 2)]], 1);
        $chat($cliente('Valeria Flores'), [[true, 'Confirmo el baño de Simba para el jueves.', $hoy->subDay()->setTime(18, 0)], [false, 'Perfecto, la esperamos a las 11:00.', $hoy->subDay()->setTime(18, 5)]]);
        $chat($cliente('Pablo Rey'), [[false, 'Thor está listo para recoger en guardería.', $hoy->subDays(2)->setTime(17, 0)]]);

        foreach ([
            ['vacunas', 'Recordatorio de vacunas de diciembre', 'WhatsApp'],
            ['senior', 'Chequeo senior', 'WhatsApp + Email'],
            ['peluqueria', 'Promo baño navideño', 'Email'],
        ] as [$clave, $n, $canal]) {
            $c = Campana::create(['clave' => $clave, 'nombre' => $n, 'segmento' => Campana::SEGMENTOS[$clave], 'canal' => $canal, 'alcance' => 0]);
            $c->update(['alcance' => $c->destinatarios()->count()]);
        }

        // ── Peluquería y guardería ──────────────────────────────
        foreach ([['Simba', 'Baño y corte', '09:00', 0], ['Mía', 'Baño medicado', '10:00', 1], ['Rocco', 'Corte de uñas', '10:30', 1], ['Bruno', 'Baño y deslanado', '11:30', 2], ['Lola', 'Corte estilo', '08:30', 3]] as [$p, $s, $h, $e]) {
            TurnoEstetica::create(['mascota_id' => $pet($p)->id, 'servicio' => $s, 'inicio' => $hoy->setTimeFromTimeString($h), 'etapa' => $e]);
        }
        foreach ([['Bruno', -2, 2, 'Dieta propia, 2 tomas'], ['Mía', -1, 1, 'Ansiosa con otros perros'], ['Nube', 0, 7, 'Medicación diaria 08:00'], ['Thor', 0, 0, 'Recoge a las 19:00']] as [$p, $desde, $hasta, $nota]) {
            EstanciaGuarderia::create(['mascota_id' => $pet($p)->id, 'desde' => $hoy->addDays($desde), 'hasta' => $hoy->addDays($hasta), 'nota' => $nota]);
        }

        // ── Compras ─────────────────────────────────────────────
        $insumo = fn (string $nombre): Producto => Producto::where('nombre', $nombre)->firstOrFail();
        foreach ([['Ketamina 50 ml', 'Medicamentos', 95, 4, 5], ['Vacuna séxtuple', 'Biológicos', 38, 12, 20], ['Suero Hartmann 1 L', 'Insumos', 9, 80, 40], ['Jeringas 3 ml', 'Insumos', 0.6, 900, 300]] as [$n, $cat, $p, $s, $min]) {
            Producto::create(['nombre' => $n, 'slug' => Str::slug($n), 'categoria' => $cat, 'precio' => $p, 'stock' => $s, 'stock_minimo' => $min, 'en_tienda' => false]);
        }
        $renal = Producto::where('slug', 'alimento-renal-2-kg')->firstOrFail();
        foreach ([
            ['OC-0328', 'Pet Accesorios E.I.R.L.', 890, -6, EstadoCompra::Recibida, [[null, 'Collares, correas, juguetes', 1, 890]]],
            ['OC-0329', 'Insumos Médicos Lima', 1340, -3, EstadoCompra::Recibida, [[$insumo('Suero Hartmann 1 L'), 'Suero Hartmann', 60, 14.33, 'SH-2611', 18], [$insumo('Jeringas 3 ml'), 'jeringas', 500, 0.96, 'JR-0930', 36]]],
            ['OC-0330', 'Nutrican Perú', 2160, 3, EstadoCompra::Enviada, [[$renal, 'Alimento renal 2 kg', 24, 90, 'AR-2612', 14]]],
            ['OC-0331', 'Distribuidora VetSur S.A.C.', 2860, 1, EstadoCompra::EnCamino, [[$insumo('Ketamina 50 ml'), 'Ketamina 50 ml', 10, 140, 'KT-0061', 24], [$insumo('Vacuna séxtuple'), 'Vacuna séxtuple', 40, 36.5, 'VS-2633', 12]]],
        ] as [$cod, $prov, $total, $dias, $estado, $items]) {
            $oc = OrdenCompra::create(['codigo' => $cod, 'proveedor_id' => Proveedor::firstOrCreate(['nombre' => $prov])->id, 'total' => $total, 'entrega_en' => $hoy->addDays($dias), 'estado' => $estado, 'recibida_at' => $estado === EstadoCompra::Recibida ? $hoy->addDays($dias) : null]);
            foreach ($items as $it) {
                [$prod, $d, $q, $costo] = $it;
                $oc->items()->create(['producto_id' => $prod?->id, 'descripcion' => $d, 'cantidad' => $q, 'costo' => $costo, 'lote' => $it[4] ?? null, 'vence_en' => isset($it[5]) ? $hoy->addMonths($it[5]) : null]);
            }
        }

        // ── Lotes de inventario ─────────────────────────────────
        $lotesDemo = ['Ketamina 50 ml' => ['KT-0045', 2], 'Vacuna séxtuple' => ['VS-2588', 1], 'Alimento renal 2 kg' => ['AR-2540', 4], 'Pipeta antipulgas perro 10–20 kg' => ['PP-1187', 2], 'Tableta antiparasitaria interna' => ['TA-0912', 9]];
        foreach (Producto::all() as $i => $p) {
            [$codigo, $meses] = $lotesDemo[$p->nombre] ?? [strtoupper(substr(Str::slug($p->nombre, ''), 0, 2)).'-'.str_pad((string) (1000 + $i * 37), 4, '0', STR_PAD_LEFT), 8 + $i % 14];
            $lote = $p->lotes()->create(['codigo' => $codigo, 'vence_en' => $hoy->addMonths($meses), 'cantidad' => $p->stock]);
            $p->update(['lote' => $lote->codigo, 'vence_en' => $lote->vence_en]);
        }

        // ── Gastos ──────────────────────────────────────────────
        $mes = $hoy->startOfMonth();
        foreach ([
            // [concepto, proveedor, categoría, día de vencimiento, monto, pagado, [tipo, serie, número, RUC] del comprobante]
            ['Alquiler local Centro', 'Inmobiliaria Lince S.A.C.', 'Alquiler', 4, 6500, true, ['01', 'F001', '00000842', '20547896321']],
            ['Planilla quincenal', 'Personal', 'Planilla', 14, 18400, false, null],
            ['Luz del Sur', 'Luz del Sur S.A.A.', 'Servicios', 11, 920, false, ['14', 'S205', '0045871236', '20331898008']],
            ['Sedapal', 'Sedapal', 'Servicios', 13, 310, false, ['14', 'S001', '0012457896', '20100152356']],
            ['Distribuidora VetSur', 'Distribuidora VetSur S.A.C.', 'Proveedores', 19, 2860, false, ['01', 'F002', '00003318', '20604587123']],
            ['Mantenimiento de autoclave', 'TecnoMed E.I.R.L.', 'Equipos', 2, 450, true, ['01', 'E001', '00000157', '20512369874']],
            ['Publicidad en redes', 'Meta Platforms', 'Marketing', 9, 600, false, null], // proveedor del exterior: sin comprobante peruano
        ] as [$c, $p, $cat, $dia, $monto, $pagado, $cpe]) {
            Gasto::create([
                'concepto' => $c, 'proveedor' => $p, 'categoria' => $cat, 'vence_en' => $mes->addDays($dia), 'monto' => $monto, 'pagado_at' => $pagado ? $mes->addDays($dia) : null,
                'comprobante_tipo' => $cpe[0] ?? null, 'serie' => $cpe[1] ?? null, 'numero' => $cpe[2] ?? null, 'proveedor_ruc' => $cpe[3] ?? null,
                'emitido_en' => $cpe ? $mes->addDays(max(0, $dia - 5)) : null,
            ]);
        }

        // ── Planes de salud ─────────────────────────────────────
        foreach ([
            ['Plan Esencial', 'esencial', 'Cachorros y gatitos hasta 1 año', 49, false, ['Todas las vacunas del primer año', '2 consultas generales', 'Desparasitación trimestral', '10 % de descuento en tienda'], ['consultas' => 2, 'descuento' => 10]],
            ['Plan Salud Total', 'salud-total', 'Perros y gatos adultos', 69, true, ['Vacunas anuales incluidas', 'Consultas ilimitadas en horario normal', '1 limpieza dental al año', 'Desparasitación trimestral', '15 % de descuento en tienda y laboratorio'], ['consultas' => null, 'descuento' => 15]],
            ['Plan Senior', 'senior', 'Mascotas de 8 años o más', 89, false, ['Chequeo senior semestral con análisis', 'Consultas ilimitadas', 'Radiografía anual', '20 % de descuento en medicamentos'], ['consultas' => null, 'descuento' => 20, 'descuento_categorias' => ['Antiparasitarios', 'Medicamentos']]],
        ] as [$n, $slug, $para, $precio, $popular, $beneficios, $incluye]) {
            Plan::create(['nombre' => $n, 'slug' => $slug, 'para' => $para, 'precio' => $precio, 'popular' => $popular, 'beneficios' => $beneficios, 'incluye' => $incluye]);
        }

        // ── Configuración ───────────────────────────────────────
        Ajuste::guardar('recordatorios', array_map(fn (array $r) => $r[2], config()->array('clinica.recordatorios')));

        // ── Auditoría (registros de ejemplo) ────────────────────
        foreach ([
            ['09:01', $carla, 'Caja', 'Abrió caja con S/ 300.00'],
            ['10:20', $paz, 'Recetas', 'Anuló la receta R-0871 (dosis incorrecta)'],
            ['11:02', $carla, 'Agenda', 'Reprogramó la cita de Kiwi a las 13:30'],
            ['12:40', $laura, 'Clínica', 'Editó la historia clínica de Luna (P-0142)'],
            ['13:15', $carla, 'Caja', 'Registró cobro de S/ 450.00 con Yape · F-2319'],
            ['13:48', $diego, 'Inventario', 'Retiró 1 ketamina 50 ml · lote KT-0045 · uso en quirófano'],
            ['14:02', $ruiz, 'Recetas', 'Emitió receta de meloxicam para Toby (P-0244)'],
        ] as [$h, $u, $modulo, $accion]) {
            activity($modulo)->causedBy($u)->createdAt($hoy->setTimeFromTimeString($h))->log($accion);
        }
    }

    /**
     * @param  list<array{0: string, 1: int}>  $lineas
     */
    private function pedido(User $u, string $codigo, CarbonImmutable $fecha, array $lineas, EstadoPedido $estado, string $metodo): Pedido
    {
        $items = [];
        $subtotal = 0;
        foreach ($lineas as [$nombre, $cant]) {
            $p = Producto::where('nombre', $nombre)->firstOrFail();
            $items[] = ['producto_id' => $p->id, 'nombre' => $p->nombre, 'precio' => $p->precio, 'cantidad' => $cant];
            $subtotal += (float) $p->precio * $cant;
        }
        $pedido = Pedido::create(['codigo' => $codigo, 'user_id' => $u->id, 'cliente_nombre' => $u->name, 'cliente_documento' => (string) $u->document, 'cliente_telefono' => (string) $u->phone, 'cliente_email' => $u->email, 'entrega' => 'recojo', 'sucursal_id' => Sucursal::where('nombre', 'Centro')->value('id'), 'metodo_pago' => $metodo, 'comprobante_tipo' => 'boleta', 'subtotal' => $subtotal, 'envio' => 0, 'total' => $subtotal, 'estado' => $estado, 'created_at' => $fecha, 'updated_at' => $fecha]);
        $pedido->items()->createMany($items);

        return $pedido;
    }
}
