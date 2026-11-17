<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Máquinas de los clientes
        Schema::create('maquinas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained();
            $table->string('tipo', 30)->default('espresso'); // espresso | superautomatica | molino | filtro | granizadora | otra
            $table->string('marca', 60);
            $table->string('modelo', 80)->nullable();
            $table->string('serie', 80)->nullable();
            $table->unsignedTinyInteger('grupos')->nullable();
            $table->string('voltaje', 20)->nullable();
            $table->date('fecha_compra')->nullable();
            $table->string('ubicacion', 150)->nullable();  // sede / punto donde está instalada
            $table->date('proximo_mantenimiento')->nullable();
            $table->text('notas')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->index(['marca', 'modelo']);
        });

        // Catálogo de mano de obra con tarifa
        Schema::create('servicios', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->text('descripcion')->nullable();
            $table->decimal('tarifa', 14, 2)->default(0);
            $table->unsignedSmallInteger('dias_proximo_mantenimiento')->nullable(); // preventivo: sugerir próxima visita
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('ordenes_servicio', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 20)->unique();         // OS-000001
            $table->string('codigo_consulta', 12)->unique(); // el cliente consulta el estado con este código
            $table->foreignId('maquina_id')->constrained();
            $table->foreignId('cliente_id')->constrained();
            $table->foreignId('tecnico_id')->nullable()->constrained();
            $table->foreignId('lista_precio_id')->constrained('listas_precio');
            $table->string('tipo', 20)->default('correctivo'); // correctivo | preventivo | instalacion | garantia | diagnostico
            // recibida | diagnostico | cotizada | aprobada | en_reparacion | esperando_repuesto | lista | entregada | cancelada
            $table->string('estado', 20)->default('recibida');
            $table->string('prioridad', 10)->default('normal'); // baja | normal | alta
            $table->date('fecha_ingreso');
            $table->date('fecha_estimada')->nullable();
            $table->dateTime('fecha_entrega')->nullable();
            $table->text('falla_reportada');
            $table->text('accesorios_recibidos')->nullable();  // portafiltros, mangueras...
            $table->text('diagnostico')->nullable();
            $table->text('trabajo_realizado')->nullable();
            $table->text('recomendaciones')->nullable();
            $table->decimal('total_mano_obra', 14, 2)->default(0);
            $table->decimal('total_repuestos', 14, 2)->default(0);
            $table->decimal('costo_repuestos', 14, 2)->default(0);
            $table->decimal('descuento', 14, 2)->default(0);
            $table->decimal('total', 14, 2)->default(0);
            $table->unsignedSmallInteger('garantia_dias')->default(30);
            $table->date('garantia_hasta')->nullable();
            $table->foreignId('orden_garantia_de_id')->nullable()->constrained('ordenes_servicio'); // reingreso por garantía
            $table->foreignId('user_id')->nullable()->constrained();
            $table->timestamps();
            $table->index(['estado', 'fecha_ingreso']);
        });

        Schema::create('orden_trabajos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->foreignId('servicio_id')->nullable()->constrained();
            $table->foreignId('tecnico_id')->nullable()->constrained();
            $table->string('descripcion', 255);
            $table->decimal('cantidad', 8, 2)->default(1); // horas o veces
            $table->decimal('valor_unitario', 14, 2);
            $table->decimal('total', 14, 2);
            $table->timestamps();
        });

        Schema::create('orden_repuestos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->foreignId('producto_id')->constrained();
            $table->string('descripcion', 255);
            $table->decimal('cantidad', 12, 2);
            $table->decimal('precio_unitario', 14, 2);
            $table->decimal('costo_unitario', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->timestamps();
        });

        // Bitácora: todo lo que pasa con la orden (estados, notas, repuestos, pagos)
        Schema::create('orden_eventos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_servicio_id')->constrained('ordenes_servicio')->cascadeOnDelete();
            $table->string('tipo', 20); // estado | nota | repuesto | trabajo | pago
            $table->string('estado_anterior', 20)->nullable();
            $table->string('estado_nuevo', 20)->nullable();
            $table->text('detalle');
            $table->foreignId('user_id')->nullable()->constrained();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orden_eventos');
        Schema::dropIfExists('orden_repuestos');
        Schema::dropIfExists('orden_trabajos');
        Schema::dropIfExists('ordenes_servicio');
        Schema::dropIfExists('servicios');
        Schema::dropIfExists('maquinas');
    }
};
