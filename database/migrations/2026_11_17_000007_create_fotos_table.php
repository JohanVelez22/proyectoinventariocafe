<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fotos de productos, máquinas y órdenes de servicio (antes / durante / después)
        Schema::create('fotos', function (Blueprint $table) {
            $table->id();
            $table->morphs('fotografiable');
            $table->string('etapa', 10)->default('general'); // general | antes | durante | despues
            $table->string('ruta', 255);                     // relativa a storage/app/private
            $table->string('nombre_original', 255)->nullable();
            $table->string('descripcion', 255)->nullable();
            $table->unsignedSmallInteger('ancho')->nullable();
            $table->unsignedSmallInteger('alto')->nullable();
            $table->unsignedInteger('tamano')->nullable();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fotos');
    }
};
