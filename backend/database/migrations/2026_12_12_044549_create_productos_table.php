<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 40)->unique();
            $table->string('nombre', 120);
            $table->string('categoria', 80);
            $table->text('descripcion')->nullable();
            $table->decimal('precio', 10, 2);
            $table->string('imagen_ruta')->nullable();
            $table->string('estado', 15)->default('activo');
            $table->unsignedInteger('existencia')->default(0);
            $table->unsignedInteger('reservadas')->default(0);
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['estado', 'categoria']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                ALTER TABLE productos
                ADD CONSTRAINT productos_saldo_chk CHECK (existencia >= 0 AND reservadas >= 0 AND reservadas <= existencia),
                ADD CONSTRAINT productos_precio_chk CHECK (precio > 0),
                ADD CONSTRAINT productos_estado_chk CHECK (estado IN ('activo', 'inactivo'))
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};
