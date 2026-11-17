<?php

// Una ruta relativa en .env (p. ej. database/demo.sqlite) se toma desde la raíz del proyecto, no desde public/
$ruta = fn (?string $valor, string $defecto) => ! $valor ? $defecto
    : (preg_match('#^([A-Za-z]:[\\\\/]|[\\\\/])#', $valor) ? $valor : base_path($valor));

// Ejecutables que usa la actualización desde GitHub (Sistema → Actualizar). Ajustar en .env si no están en el PATH.
return [
    'git' => env('RICAMBIO_GIT', 'git'),
    'composer' => env('RICAMBIO_COMPOSER', 'composer'),
    'npm' => env('RICAMBIO_NPM', 'npm'),

    // Carpetas de datos (las pruebas automáticas las cambian a una carpeta temporal)
    'carpeta_respaldos' => $ruta(env('RICAMBIO_RESPALDOS'), storage_path('app/respaldos')),
    'carpeta_privada' => $ruta(env('RICAMBIO_PRIVADA'), storage_path('app/private')),

    /*
     * Modo demostración (demo.bat): base de datos propia, sin acceso a actualizar, restaurar ni borrar respaldos,
     * y las cuentas de prueba no se pueden modificar. Los datos se reinician cada noche.
     */
    'demo' => (bool) env('RICAMBIO_DEMO', false),
    'demo_cuentas' => [
        ['Administrador', 'admin@ricambio.test', 'Ricambio2026!'],
        ['Vendedor', 'ventas@ricambio.test', 'Ventas2026!'],
        ['Técnico', 'tecnico@ricambio.test', 'Tecnico2026!'],
    ],
];
