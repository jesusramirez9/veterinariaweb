<?php

// Menú del panel. Cada item genera la ruta admin.{id} y el permiso ver-{id}.
// 'page' = componente Livewire en resources/views/pages/admin. Sin 'page' → pantalla "pendiente".
return [
    'menu' => [
        'General' => [
            ['id' => 'dashboard', 'label' => 'Resumen', 'page' => 'dashboard'],
            ['id' => 'agenda', 'label' => 'Agenda', 'page' => 'agenda'],
            ['id' => 'emergencias', 'label' => 'Emergencias'],
            ['id' => 'reservas', 'label' => 'Reservas online', 'page' => 'reservas'],
        ],
        'Clínica' => [
            ['id' => 'pacientes', 'label' => 'Pacientes', 'page' => 'pacientes.index'],
            ['id' => 'clientes', 'label' => 'Clientes'],
            ['id' => 'hospital', 'label' => 'Hospitalización'],
            ['id' => 'cirugias', 'label' => 'Cirugías'],
            ['id' => 'laboratorio', 'label' => 'Laboratorio'],
            ['id' => 'certificados', 'label' => 'Certificados'],
        ],
        'Clientes' => [
            ['id' => 'mensajes', 'label' => 'Mensajería'],
        ],
        'Servicios' => [
            ['id' => 'estetica', 'label' => 'Peluquería y guardería'],
        ],
        'Ventas' => [
            ['id' => 'tienda', 'label' => 'Tienda', 'page' => 'tienda'],
            ['id' => 'caja', 'label' => 'Caja'],
            ['id' => 'facturacion', 'label' => 'Facturación'],
            ['id' => 'sunat', 'label' => 'Comprobantes SUNAT'],
        ],
        'Operación' => [
            ['id' => 'inventario', 'label' => 'Inventario', 'page' => 'inventario'],
            ['id' => 'compras', 'label' => 'Compras'],
            ['id' => 'gastos', 'label' => 'Gastos'],
            ['id' => 'reportes', 'label' => 'Reportes'],
        ],
        'Ajustes' => [
            ['id' => 'sucursales', 'label' => 'Sucursales'],
            ['id' => 'usuarios', 'label' => 'Usuarios y roles', 'page' => 'usuarios'],
            ['id' => 'auditoria', 'label' => 'Auditoría'],
            ['id' => 'config', 'label' => 'Configuración'],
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
];
