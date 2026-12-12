<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_inventario', function (Blueprint $table) {
            $table->id();
            $table->foreignId('producto_id')->constrained('productos');
            $table->foreignId('pedido_id')->nullable()->constrained('pedidos');
            $table->foreignId('venta_id')->nullable()->constrained('ventas');
            $table->string('tipo', 16);
            $table->integer('delta_existencia');
            $table->integer('delta_reservadas');
            $table->string('motivo', 255)->nullable();
            $table->uuid('clave_operacion');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['producto_id', 'clave_operacion']);
            $table->index(['producto_id', 'created_at']);
            $table->index(['tipo', 'created_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                ALTER TABLE movimientos_inventario
                ADD CONSTRAINT movimientos_inventario_cambio_chk CHECK (
                    (tipo = 'entrada' AND pedido_id IS NULL AND venta_id IS NULL AND delta_existencia > 0 AND delta_reservadas = 0)
                    OR (tipo = 'ajuste' AND pedido_id IS NULL AND venta_id IS NULL AND delta_existencia <> 0 AND delta_reservadas = 0 AND motivo IS NOT NULL)
                    OR (tipo = 'apartado' AND pedido_id IS NOT NULL AND venta_id IS NULL AND delta_existencia = 0 AND delta_reservadas > 0)
                    OR (tipo = 'liberacion' AND pedido_id IS NOT NULL AND venta_id IS NULL AND delta_existencia = 0 AND delta_reservadas < 0)
                    OR (tipo = 'venta' AND pedido_id IS NULL AND venta_id IS NOT NULL AND delta_existencia < 0 AND (delta_reservadas = 0 OR delta_reservadas = delta_existencia))
                    OR (tipo = 'devolucion' AND pedido_id IS NULL AND venta_id IS NOT NULL AND delta_existencia > 0 AND delta_reservadas = 0)
                )
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_inventario');
    }
};
