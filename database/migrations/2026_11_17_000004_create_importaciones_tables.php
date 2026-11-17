<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('importaciones', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->unique();             // IMP-000001
            $table->foreignId('proveedor_id')->constrained('proveedores');
            $table->string('factura_proveedor', 40)->nullable();
            $table->date('fecha');
            $table->string('moneda', 3)->default('EUR');
            $table->decimal('trm', 12, 2);                       // pesos por unidad de moneda
            $table->decimal('arancel_pct', 6, 2)->default(10);
            $table->decimal('iva_pct', 6, 2)->default(19);
            $table->boolean('iva_como_costo')->default(true);
            // flete: prorrateo_peso | prorrateo_valor | tarifa_gramo | fijo_linea
            $table->string('metodo_flete', 20)->default('prorrateo_valor');
            $table->decimal('flete_moneda', 14, 2)->default(0);  // transporte de la factura (en moneda)
            $table->decimal('otros_costos_cop', 14, 2)->default(0); // agenciamiento, bodegaje... se prorratea por valor
            $table->decimal('tarifa_gramo', 10, 2)->nullable();  // COP/g si el método es tarifa_gramo
            $table->decimal('fijo_linea_cop', 14, 2)->nullable(); // COP por línea si el método es fijo_linea
            $table->decimal('peso_neto_kg', 10, 3)->nullable();
            $table->string('guia', 60)->nullable();
            $table->string('estado', 15)->default('borrador');    // borrador | recibida | anulada
            $table->boolean('actualizar_precios')->default(true);
            $table->timestamp('recibida_en')->nullable();
            $table->text('notas')->nullable();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->timestamps();
        });

        Schema::create('importacion_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('importacion_id')->constrained('importaciones')->cascadeOnDelete();
            $table->foreignId('producto_id')->nullable()->constrained();
            $table->string('codigo', 40);
            $table->string('descripcion', 255);
            $table->decimal('cantidad', 12, 2);
            $table->decimal('precio_moneda', 14, 4);
            $table->unsignedInteger('peso_g')->nullable();       // peso unitario en gramos
            $table->decimal('factor_ganancia', 6, 3)->nullable(); // null = regla por defecto
            $table->decimal('factor_gastos', 6, 3)->nullable();
            $table->decimal('precio_sugerido', 14, 2)->nullable(); // "posible venta"
            $table->decimal('precio_maximo', 14, 2)->nullable();   // "máximo"
            // resultado del costeo (se guarda al recibir para dejar trazabilidad)
            $table->decimal('costo_unitario', 14, 2)->nullable();
            $table->decimal('precio_calculado', 14, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('importacion_items');
        Schema::dropIfExists('importaciones');
    }
};
