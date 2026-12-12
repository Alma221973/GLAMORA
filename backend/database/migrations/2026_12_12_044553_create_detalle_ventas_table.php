<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalles_venta', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_id')->constrained('ventas');
            $table->foreignId('producto_id')->nullable()->constrained('productos');
            $table->foreignId('servicio_id')->nullable()->constrained('servicios');
            $table->string('nombre_acordado', 120);
            $table->unsignedInteger('cantidad');
            $table->decimal('precio_unitario', 10, 2);
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['venta_id', 'id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                ALTER TABLE detalles_venta
                ADD CONSTRAINT detalles_venta_item_chk CHECK ((producto_id IS NULL) <> (servicio_id IS NULL)),
                ADD CONSTRAINT detalles_venta_importe_chk CHECK (cantidad > 0 AND precio_unitario > 0)
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('detalles_venta');
    }
};
