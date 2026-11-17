<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 40)->unique();              // código del proveedor (ej. 300015/11)
            $table->string('descripcion', 255);
            $table->foreignId('categoria_id')->nullable()->constrained('categorias');
            $table->foreignId('proveedor_id')->nullable()->constrained('proveedores');
            $table->string('marca_compatible', 150)->nullable(); // Cimbali, Astoria, Nuova Simonelli...
            $table->string('unidad', 10)->default('UND');
            $table->string('ubicacion', 40)->nullable();          // estante / cajón
            $table->string('hs_code', 20)->nullable();
            $table->string('origen', 40)->nullable();
            $table->unsignedInteger('peso_g')->nullable();
            $table->decimal('stock', 12, 2)->default(0);
            $table->decimal('stock_minimo', 12, 2)->default(0);
            $table->decimal('costo_promedio', 14, 2)->default(0); // COP, ponderado
            $table->decimal('ultimo_costo', 14, 2)->default(0);   // costo puesto de la última importación
            $table->decimal('precio_publico', 14, 2)->default(0); // "otros gastos" del Excel
            $table->decimal('precio_sugerido', 14, 2)->nullable(); // "posible venta" del Excel
            $table->decimal('precio_maximo', 14, 2)->nullable();   // "máximo" del Excel
            $table->boolean('es_servicio')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->index(['activo', 'descripcion']);
        });

        // Precio manual por lista (si existe manda sobre el cálculo)
        Schema::create('producto_precios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lista_precio_id')->constrained('listas_precio')->cascadeOnDelete();
            $table->decimal('precio', 14, 2);
            $table->timestamps();
            $table->unique(['producto_id', 'lista_precio_id']);
        });

        // Kardex
        Schema::create('movimientos_inventario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained();
            $table->string('tipo', 30); // entrada_importacion | salida_venta | salida_servicio | devolucion_venta | devolucion_servicio | ajuste_entrada | ajuste_salida | inventario_inicial
            $table->decimal('cantidad', 12, 2);     // con signo: + entra, − sale
            $table->decimal('costo_unitario', 14, 2)->default(0);
            $table->decimal('saldo', 12, 2);        // stock después del movimiento
            $table->decimal('costo_promedio', 14, 2)->default(0);
            $table->nullableMorphs('referencia');   // Venta, OrdenServicio, Importacion
            $table->string('detalle', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->timestamps();
            $table->index(['producto_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_inventario');
        Schema::dropIfExists('producto_precios');
        Schema::dropIfExists('productos');
    }
};
