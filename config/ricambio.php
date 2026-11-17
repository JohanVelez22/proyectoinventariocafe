<?php

// Ejecutables que usa la actualización desde GitHub (Sistema → Actualizar). Ajustar en .env si no están en el PATH.
return [
    'git' => env('RICAMBIO_GIT', 'git'),
    'composer' => env('RICAMBIO_COMPOSER', 'composer'),
    'npm' => env('RICAMBIO_NPM', 'npm'),

    // Carpetas de datos (las pruebas automáticas las cambian a una carpeta temporal)
    'carpeta_respaldos' => env('RICAMBIO_RESPALDOS', storage_path('app/respaldos')),
    'carpeta_privada' => env('RICAMBIO_PRIVADA', storage_path('app/private')),
];
