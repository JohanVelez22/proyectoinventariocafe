<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Compras: categoría del artículo nuevo y precio de venta fijado a mano al comprar (opcional). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compra_items', function (Blueprint $t) {
            $t->foreignId('categoria_id')->nullable()->after('descripcion')->constrained('categorias')->nullOnDelete();
            $t->decimal('precio_venta', 14, 2)->nullable()->after('total');
        });
    }

    public function down(): void
    {
        Schema::table('compra_items', function (Blueprint $t) {
            $t->dropConstrainedForeignId('categoria_id');
            $t->dropColumn('precio_venta');
        });
    }
};
