<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conceptos_caja', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80);
            $table->string('tipo', 10);                 // ingreso | egreso
            $table->string('clave', 30)->nullable()->unique(); // conceptos del sistema: venta, taller, compra
            $table->boolean('es_gasto')->default(true); // egreso que es gasto operativo (no compra de mercancía)
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // Libro de caja: todo ingreso y egreso de dinero, con su origen (pago de venta/orden, compra) o manual
        Schema::create('movimientos_caja', function (Blueprint $table) {
            $table->id();
            $table->date('fecha');
            $table->string('tipo', 10);                 // ingreso | egreso
            $table->foreignId('concepto_caja_id')->constrained('conceptos_caja');
            $table->string('metodo', 20)->default('efectivo');
            $table->decimal('monto', 14, 2);
            $table->string('tercero', 150)->nullable(); // a quién se pagó o quién pagó
            $table->string('descripcion', 255)->nullable();
            $table->nullableMorphs('origen');           // pago | compra
            $table->boolean('anulado')->default(false);
            $table->string('motivo_anulacion', 255)->nullable();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->timestamps();
            $table->index(['fecha', 'anulado']);
        });

        // Cierre diario con arqueo del efectivo
        Schema::create('cierres_caja', function (Blueprint $table) {
            $table->id();
            $table->date('fecha')->unique();
            $table->decimal('base_inicial', 14, 2)->default(0);     // efectivo con que abrió la caja
            $table->decimal('ingresos', 14, 2)->default(0);
            $table->decimal('egresos', 14, 2)->default(0);
            $table->json('por_metodo')->nullable();                 // {efectivo: {ingresos, egresos}, ...}
            $table->decimal('efectivo_esperado', 14, 2)->default(0);
            $table->decimal('efectivo_contado', 14, 2)->default(0);
            $table->decimal('diferencia', 14, 2)->default(0);       // contado − esperado
            $table->decimal('base_siguiente', 14, 2)->default(0);   // efectivo que se deja para el otro día
            $table->unsignedInteger('movimientos')->default(0);
            $table->text('observaciones')->nullable();
            $table->boolean('abierto')->default(false);             // reabierto por el administrador
            $table->foreignId('user_id')->nullable()->constrained();
            $table->timestamps();
        });

        // Compras nacionales (en pesos) que alimentan el inventario
        Schema::create('compras', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->unique();     // C-000001
            $table->foreignId('proveedor_id')->constrained('proveedores');
            $table->string('factura_proveedor', 40)->nullable();
            $table->date('fecha');
            $table->string('forma_pago', 10)->default('contado'); // contado | credito
            $table->string('metodo', 20)->default('efectivo');
            $table->decimal('iva_pct', 5, 2)->default(0);
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('iva', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->string('estado', 15)->default('borrador'); // borrador | recibida | anulada
            $table->boolean('actualizar_precios')->default(false);
            $table->string('motivo_anulacion', 255)->nullable();
            $table->text('notas')->nullable();
            $table->timestamp('recibida_en')->nullable();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->timestamps();
        });

        Schema::create('compra_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compra_id')->constrained()->cascadeOnDelete();
            $table->foreignId('producto_id')->nullable()->constrained();
            $table->string('codigo', 40);
            $table->string('descripcion', 255);
            $table->decimal('cantidad', 12, 2);
            $table->decimal('costo_unitario', 14, 2); // antes de IVA
            $table->decimal('total', 14, 2);
            $table->timestamps();
        });

        Schema::table('ventas', fn (Blueprint $t) => $t->timestamp('anulada_en')->nullable());
    }

    public function down(): void
    {
        Schema::table('ventas', fn (Blueprint $t) => $t->dropColumn('anulada_en'));
        Schema::dropIfExists('compra_items');
        Schema::dropIfExists('compras');
        Schema::dropIfExists('cierres_caja');
        Schema::dropIfExists('movimientos_caja');
        Schema::dropIfExists('conceptos_caja');
    }
};
