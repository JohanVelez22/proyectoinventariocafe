<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Registro de eventos (trazabilidad): quién hizo qué, cuándo, desde dónde y qué cambió. Solo se agrega, nunca se edita. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('usuario_nombre', 120)->nullable();   // se conserva aunque el usuario cambie de nombre
            $table->string('accion', 30);                        // creado, actualizado, anulado, login…
            $table->string('modulo', 30)->nullable();            // producto, venta, orden, sesion, respaldo…
            $table->unsignedBigInteger('registro_id')->nullable();
            $table->string('referencia', 190)->nullable();       // V-104, 300000 · TORNILLO…, ana@empresa.co
            $table->string('descripcion', 255);
            $table->json('antes')->nullable();
            $table->json('despues')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('navegador', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
            $table->index(['modulo', 'registro_id']);
            $table->index('accion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos');
    }
};
