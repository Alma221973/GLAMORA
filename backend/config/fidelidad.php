<?php

return [
    'activacion_utc' => env('FIDELIDAD_ACTIVACION_UTC', '2026-12-12 16:04:24'),
    'centavos_por_punto' => 10000,
    'beneficios' => [
        'cortesia-express' => ['nombre' => 'Cortesía de belleza exprés', 'puntos' => 10],
        'detalle-glamora' => ['nombre' => 'Detalle GLAMORA', 'puntos' => 20],
    ],
    'cumpleanos' => ['codigo' => 'cumpleanos-glamora', 'nombre' => 'Cortesía de cumpleaños GLAMORA', 'activo' => true],
];
