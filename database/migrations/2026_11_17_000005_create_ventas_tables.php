<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->unique();     // V-000001
            $table->foreignId('cliente_id')->constrained();
            $table->foreignId('lista_precio_id')->constrained('listas_precio');
            $table->date('fecha');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('descuento', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->decimal('costo_total', 14, 2)->default(0); // para utilidad
            $table->string('estado', 15)->default('activa');    // activa | anulada
            $table->string('motivo_anulacion', 255)->nullable();
            $table->text('notas')->nullable();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->timestamps();
            $table->index(['estado', 'fecha']);
        });

        Schema::create('venta_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_id')->constrained()->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained();
            $table->string('descripcion', 255);
            $table->decimal('cantidad', 12, 2);
            $table->decimal('precio_unitario', 14, 2);
            $table->decimal('costo_unitario', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->timestamps();
        });

        // Pagos / abonos para ventas y órdenes de servicio
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->morphs('pagable');
            $table->date('fecha');
            $table->decimal('monto', 14, 2);
            $table->string('metodo', 20)->default('efectivo'); // efectivo | transferencia | tarjeta | nequi | daviplata
            $table->string('referencia', 80)->nullable();
            $table->boolean('anulado')->default(false);
            $table->foreignId('user_id')->nullable()->constrained();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
        Schema::dropIfExists('venta_items');
        Schema::dropIfExists('ventas');
    }
};
