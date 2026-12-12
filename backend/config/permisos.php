<?php

use App\Enums\UserRole;

return [
    'sistema' => [
        UserRole::Administrador->value => [
            'clientes:leer', 'clientes:escribir', 'clientes:administrar',
            'empleados:leer', 'empleados:escribir', 'empleados:administrar',
            'servicios:leer', 'servicios:escribir', 'servicios:administrar',
            'reservaciones:leer', 'reservaciones:escribir', 'reservaciones:administrar',
            'comercio:catalogo', 'comercio:leer', 'comercio:operar', 'comercio:administrar',
            'nominas:administrar',
            'fidelidad:caja', 'fidelidad:administrar',
        ],
        UserRole::RecepcionistaCajero->value => ['clientes:leer', 'clientes:escribir', 'empleados:leer', 'servicios:leer', 'reservaciones:leer', 'reservaciones:escribir', 'comercio:catalogo', 'comercio:leer', 'comercio:operar', 'fidelidad:caja'],
        UserRole::Empleado->value => ['servicios:leer', 'reservaciones:leer', 'comercio:catalogo'],
        UserRole::Cliente->value => ['reservaciones:leer', 'reservaciones:escribir', 'comercio:catalogo', 'comercio:leer', 'comercio:pedir', 'fidelidad:propia'],
    ],
    'grupos' => [
        'Clientes' => [
            'clientes:leer' => 'Consultar directorio y fichas',
            'clientes:escribir' => 'Crear y editar fichas',
            'clientes:administrar' => 'Archivar y restaurar',
        ],
        'Empleados' => [
            'empleados:leer' => 'Consultar personal activo y cargo',
            'empleados:administrar' => 'Gestionar fichas completas y vínculos',
        ],
        'Servicios' => [
            'servicios:leer' => 'Consultar servicios activos',
            'servicios:administrar' => 'Gestionar catálogo, imágenes y papelera',
        ],
        'Reservaciones' => [
            'reservaciones:leer' => 'Consultar agenda y citas del salón',
            'reservaciones:escribir' => 'Reservar, reprogramar y gestionar estados',
            'reservaciones:administrar' => 'Gestionar turnos, ausencias y papelera',
        ],
        'Caja y productos' => [
            'comercio:operar' => 'Atender pedidos, vender y cobrar en caja propia',
            'comercio:administrar' => 'Gestionar inventario, productos y todas las ventas, incluidas anulaciones',
        ],
        'Fidelidad' => [
            'fidelidad:caja' => 'Aplicar beneficios en caja',
            'fidelidad:administrar' => 'Consultar historial y moderar valoraciones',
        ],
    ],
    'incluye' => [
        'clientes:escribir' => ['clientes:leer'],
        'clientes:administrar' => ['clientes:leer'],
        'empleados:administrar' => ['empleados:leer', 'empleados:escribir'],
        'servicios:administrar' => ['servicios:leer', 'servicios:escribir'],
        'reservaciones:escribir' => ['reservaciones:leer'],
        'reservaciones:administrar' => ['reservaciones:leer'],
        'comercio:operar' => ['comercio:leer', 'comercio:catalogo'],
        'comercio:administrar' => ['comercio:operar'],
        'fidelidad:caja' => ['comercio:operar'],
    ],
];
