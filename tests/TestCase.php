<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    private string $carpetaPruebas;

    protected function setUp(): void
    {
        parent::setUp();
        // Las pruebas NUNCA tocan los respaldos ni las fotos reales: usan una carpeta temporal propia
        $this->carpetaPruebas = sys_get_temp_dir().'/ricambio_pruebas_'.getmypid();
        config([
            'ricambio.carpeta_respaldos' => $this->carpetaPruebas.'/respaldos',
            'ricambio.carpeta_privada' => $this->carpetaPruebas.'/privada',
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->carpetaPruebas);
        parent::tearDown();
    }
}
