<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuraciones', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 60)->unique();
            $table->text('valor')->nullable();
            $table->string('descripcion')->nullable();
            $table->timestamps();
        });

        // Listas de precio: usuario final, cliente frecuente, técnico, distribuidor...
        Schema::create('listas_precio', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->unique();
            $table->string('nombre', 80);
            $table->decimal('ajuste_pct', 6, 2)->default(0);        // sobre el precio público (−15 = 15 % menos)
            $table->decimal('margen_minimo_pct', 6, 2)->default(0); // piso sobre el costo promedio
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('categorias', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80)->unique();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // Secuencias de consecutivos (V-000001, OS-000001, IMP-000001)
        Schema::create('consecutivos', function (Blueprint $table) {
            $table->string('tipo', 20)->primary();
            $table->string('prefijo', 10);
            $table->unsignedInteger('ultimo')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consecutivos');
        Schema::dropIfExists('categorias');
        Schema::dropIfExists('listas_precio');
        Schema::dropIfExists('configuraciones');
    }
};
