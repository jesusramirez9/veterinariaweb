<?php

// Menú del panel. Cada item genera la ruta admin.{id} y el permiso ver-{id}.
// 'page' = componente Livewire en resources/views/pages/admin. Sin 'page' → pantalla "pendiente".
return [
    'menu' => [
        'General' => [
            ['id' => 'dashboard', 'label' => 'Resumen', 'page' => 'dashboard'],
            ['id' => 'agenda', 'label' => 'Agenda', 'page' => 'agenda'],
            ['id' => 'emergencias', 'label' => 'Emergencias', 'page' => 'emergencias'],
            ['id' => 'reservas', 'label' => 'Reservas online', 'page' => 'reservas'],
        ],
        'Clínica' => [
            ['id' => 'pacientes', 'label' => 'Pacientes', 'page' => 'pacientes.index'],
            ['id' => 'clientes', 'label' => 'Clientes', 'page' => 'clientes'],
            ['id' => 'hospital', 'label' => 'Hospitalización', 'page' => 'hospital'],
            ['id' => 'cirugias', 'label' => 'Cirugías', 'page' => 'cirugias'],
            ['id' => 'laboratorio', 'label' => 'Laboratorio', 'page' => 'laboratorio'],
            ['id' => 'certificados', 'label' => 'Certificados', 'page' => 'certificados'],
        ],
        'Clientes' => [
            ['id' => 'mensajes', 'label' => 'Mensajería', 'page' => 'mensajes'],
        ],
        'Servicios' => [
            ['id' => 'estetica', 'label' => 'Peluquería y guardería', 'page' => 'estetica'],
        ],
        'Ventas' => [
            ['id' => 'tienda', 'label' => 'Tienda', 'page' => 'tienda'],
            ['id' => 'caja', 'label' => 'Caja', 'page' => 'caja'],
            ['id' => 'facturacion', 'label' => 'Facturación', 'page' => 'facturacion'],
            ['id' => 'sunat', 'label' => 'Comprobantes SUNAT', 'page' => 'sunat'],
        ],
        'Operación' => [
            ['id' => 'inventario', 'label' => 'Inventario', 'page' => 'inventario'],
            ['id' => 'compras', 'label' => 'Compras', 'page' => 'compras'],
            ['id' => 'gastos', 'label' => 'Gastos', 'page' => 'gastos'],
            ['id' => 'reportes', 'label' => 'Reportes', 'page' => 'reportes'],
        ],
        'Ajustes' => [
            ['id' => 'sucursales', 'label' => 'Sucursales', 'page' => 'sucursales'],
            ['id' => 'usuarios', 'label' => 'Usuarios y roles', 'page' => 'usuarios'],
            ['id' => 'auditoria', 'label' => 'Auditoría', 'page' => 'auditoria'],
            ['id' => 'config', 'label' => 'Configuración', 'page' => 'config'],
        ],
    ],

    // Permisos iniciales por rol (el Administrador tiene todos vía Gate::before)
    'roles' => [
        'Administrador' => [],
        'Veterinario' => ['dashboard', 'agenda', 'emergencias', 'pacientes', 'clientes', 'hospital', 'cirugias', 'laboratorio', 'certificados', 'mensajes', 'reportes'],
        'Recepción' => ['dashboard', 'agenda', 'reservas', 'emergencias', 'pacientes', 'clientes', 'estetica', 'tienda', 'caja', 'facturacion', 'sunat', 'mensajes'],
        'Auxiliar' => ['dashboard', 'agenda', 'hospital', 'estetica', 'inventario', 'compras'],
    ],

    'horarios' => ['09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '12:00', '15:00', '15:30', '16:00', '16:30', '17:00'],
    'envio_delivery' => 12.00,
    'igv' => 0.18,
    'guarderia_espacios' => 8,
    'teleconsulta_costo' => 120.00,

    'empresa' => [
        'razon_social' => 'Clínica Veterinaria Huellas S.A.C.',
        'nombre' => 'Clínica Veterinaria Huellas',
        'ruc' => '20612345678',
        'direccion' => 'Av. Arequipa 1450, Lince, Lima',
        'emergencias' => '01 445 2020',
        'whatsapp' => '987 654 321',
        'correo' => 'hola@huellas.vet',
    ],

    // Recordatorios automáticos (Configuración). Valor inicial; se guarda en la tabla ajustes.
    'recordatorios' => [
        'vacunas' => ['Vacunas próximas', 'WhatsApp 7 días antes', true],
        'citas' => ['Confirmación de cita', 'SMS 24 h antes', true],
        'cumpleanos' => ['Cumpleaños de la mascota', 'Email el mismo día', false],
        'facturas' => ['Facturas vencidas', 'Email cada 7 días', true],
    ],
];
