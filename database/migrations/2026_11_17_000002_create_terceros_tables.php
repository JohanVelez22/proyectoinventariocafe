<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 20)->default('usuario_final'); // usuario_final | empresa | tecnico | distribuidor
            $table->string('tipo_documento', 10)->default('CC');  // CC | NIT | CE | PAS
            $table->string('documento', 30)->nullable()->unique();
            $table->string('nombre', 150);
            $table->string('contacto', 100)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('direccion', 200)->nullable();
            $table->string('ciudad', 80)->nullable();
            $table->foreignId('lista_precio_id')->constrained('listas_precio');
            $table->text('notas')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->index(['activo', 'nombre']);
        });

        Schema::create('proveedores', function (Blueprint $table) {
            $table->id();
            $table->string('tipo', 20)->default('internacional'); // nacional | internacional
            $table->string('documento', 40)->nullable();           // NIT / VAT
            $table->string('nombre', 150);
            $table->string('pais', 60)->nullable();
            $table->string('ciudad', 80)->nullable();
            $table->string('moneda', 3)->default('EUR');           // EUR | USD | COP
            $table->string('contacto', 100)->nullable();
            $table->string('telefono', 40)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('sitio_web', 150)->nullable();
            $table->text('notas')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('tecnicos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nombre', 120);
            $table->string('documento', 30)->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('especialidad', 120)->nullable();
            $table->decimal('comision_pct', 5, 2)->default(0); // sobre la mano de obra
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tecnicos');
        Schema::dropIfExists('proveedores');
        Schema::dropIfExists('clientes');
    }
};
