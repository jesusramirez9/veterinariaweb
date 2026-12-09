<?php

namespace Database\Seeders;

use App\Enums\EstadoCita;
use App\Models\Cita;
use App\Models\Mascota;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $centro = Sucursal::create(['nombre' => 'Centro', 'direccion' => 'Av. Arequipa 1450, Lince', 'horario' => 'Lun–Sáb 8:00–20:00 · Emergencias 24 h']);
        Sucursal::create(['nombre' => 'Miraflores', 'direccion' => 'Calle Berlín 322, Miraflores', 'horario' => 'Lun–Sáb 9:00–20:00']);
        Sucursal::create(['nombre' => 'Surco', 'direccion' => 'Av. Primavera 870, Santiago de Surco', 'horario' => 'Lun–Dom 9:00–19:00']);

        foreach ([
            ['Consulta general', '30 min', 30, 450, false], ['Vacunación', '20 min', 20, 520, false], ['Baño y corte', '90 min', 90, 85, false],
            ['Limpieza dental', '2 h · requiere ayuno', 120, 380, false], ['Chequeo senior', '45 min', 45, 320, false],
            ['Desparasitación', '15 min', 15, 40, false], ['Teleconsulta', '20 min · videollamada', 20, 120, true],
        ] as [$n, $d, $m, $p, $t]) {
            Servicio::create(['nombre' => $n, 'detalle' => $d, 'duracion_min' => $m, 'precio' => $p, 'es_teleconsulta' => $t]);
        }

        foreach ([
            ['Alimento renal 2 kg', 'Alimentos', 129, 22, 15], ['Alimento cachorro razas medianas 3 kg', 'Alimentos', 98, 30, 10], ['Alimento gato adulto 1.5 kg', 'Alimentos', 62, 25, 10],
            ['Pipeta antipulgas perro 10–20 kg', 'Antiparasitarios', 39, 40, 20], ['Tableta antiparasitaria interna', 'Antiparasitarios', 28, 60, 20], ['Collar antipulgas 8 meses', 'Antiparasitarios', 68, 12, 10],
            ['Champú hipoalergénico 250 ml', 'Higiene', 32, 18, 8], ['Arena aglomerante 10 kg', 'Higiene', 45, 20, 10], ['Snacks dentales × 7', 'Higiene', 24.5, 35, 10],
            ['Correa reflectiva', 'Accesorios', 35, 14, 5], ['Cama ortopédica M', 'Accesorios', 149, 6, 3], ['Juguete mordedor de caucho', 'Juguetes', 18, 3, 6],
        ] as [$n, $c, $p, $s, $min]) {
            Producto::create(['nombre' => $n, 'slug' => Str::slug($n), 'categoria' => $c, 'precio' => $p, 'stock' => $s, 'stock_minimo' => $min]);
        }

        $admin = User::create(['name' => 'Dra. Laura Méndez', 'email' => 'laura@huellas.vet', 'password' => 'password', 'email_verified_at' => now()]);
        $admin->assignRole('Administrador', 'Veterinario');
        $ruiz = User::create(['name' => 'Dr. Andrés Ruiz', 'email' => 'andres@huellas.vet', 'password' => 'password', 'email_verified_at' => now()]);
        $ruiz->assignRole('Veterinario');
        User::create(['name' => 'Carla Núñez', 'email' => 'carla@huellas.vet', 'password' => 'password', 'email_verified_at' => now()])->assignRole('Recepción');

        $ana = User::create(['name' => 'Ana Torres Ríos', 'email' => 'ana.torres@mail.com', 'password' => 'password', 'document' => '41239876', 'phone' => '987 112 340', 'address' => 'Jr. Pumacahua 2210, Lince', 'marketing_opt_in' => true, 'email_verified_at' => now()]);
        $luna = Mascota::create(['user_id' => $ana->id, 'codigo' => 'P-0142', 'nombre' => 'Luna', 'especie' => 'Perro', 'raza' => 'Golden Retriever', 'sexo' => 'Hembra', 'nacimiento' => now()->subYears(4), 'peso_kg' => 28.4, 'microchip' => '985112004563210', 'alergias' => 'Penicilina']);
        $nala = Mascota::create(['user_id' => $ana->id, 'codigo' => 'P-0211', 'nombre' => 'Nala', 'especie' => 'Gato', 'raza' => 'Siamés', 'sexo' => 'Hembra', 'nacimiento' => now()->subYears(9), 'peso_kg' => 3.6, 'microchip' => '985112004771023']);

        $luna->vacunas()->createMany([
            ['nombre' => 'Séxtuple (DHPPi+L)', 'aplicada_en' => now()->subYear()->addDays(4), 'refuerzo_en' => now()->addDays(4)],
            ['nombre' => 'Antirrábica', 'aplicada_en' => now()->subMonths(9), 'refuerzo_en' => now()->addMonths(3)],
            ['nombre' => 'Bordetella', 'aplicada_en' => now()->subMonths(16), 'refuerzo_en' => now()->subMonths(4)],
        ]);
        $nala->vacunas()->create(['nombre' => 'Triple felina', 'aplicada_en' => now()->subMonths(11), 'refuerzo_en' => now()->addMonth()]);
        $luna->consultas()->createMany([
            ['veterinario_id' => $admin->id, 'fecha' => now()->subDays(6), 'motivo' => 'Consulta general', 'nota' => 'Paciente alerta, mucosas rosadas. Leve sarro en premolares.', 'tratamiento' => 'Vacuna séxtuple. Limpieza dental sugerida en 3 meses.'],
            ['veterinario_id' => $ruiz->id, 'fecha' => now()->subMonths(3), 'motivo' => 'Otitis externa', 'nota' => 'Prurito auricular derecho de 5 días. Citología: Malassezia.', 'tratamiento' => 'Limpieza ótica y gotas por 7 días.'],
        ]);

        $consulta = Servicio::where('nombre', 'Consulta general')->first();
        foreach ([['09:00', $luna, $admin], ['09:30', $nala, $ruiz], ['11:00', $luna, $admin]] as [$h, $m, $v]) {
            Cita::create(['mascota_id' => $m->id, 'servicio_id' => $consulta->id, 'sucursal_id' => $centro->id, 'veterinario_id' => $v->id, 'inicio' => today()->setTimeFromTimeString($h), 'estado' => EstadoCita::Programada, 'canal' => 'recepcion']);
        }
    }
}
