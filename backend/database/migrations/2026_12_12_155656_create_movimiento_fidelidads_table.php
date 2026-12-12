<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_fidelidad', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes');
            $table->foreignId('venta_id')->constrained('ventas');
            $table->foreignId('movimiento_origen_id')->nullable()->unique();
            $table->string('tipo', 24);
            $table->integer('puntos');
            $table->string('beneficio_codigo', 40)->nullable();
            $table->string('beneficio_nombre', 120)->nullable();
            $table->string('clave_operacion', 80)->unique();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['venta_id', 'tipo']);
            $table->unique(['id', 'cliente_id', 'venta_id'], 'fidelidad_origen_scope_unique');
            $table->foreign(['movimiento_origen_id', 'cliente_id', 'venta_id'], 'fidelidad_origen_scope_fk')
                ->references(['id', 'cliente_id', 'venta_id'])->on('movimientos_fidelidad');
            $table->index(['cliente_id', 'created_at']);
            $table->index(['tipo', 'created_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                ALTER TABLE movimientos_fidelidad
                ADD CONSTRAINT fidelidad_movimiento_chk CHECK (
                    (tipo = 'acreditacion' AND puntos > 0 AND movimiento_origen_id IS NULL)
                    OR (tipo = 'canje' AND puntos < 0 AND movimiento_origen_id IS NULL)
                    OR (tipo = 'reversion_acreditacion' AND puntos < 0 AND movimiento_origen_id IS NOT NULL)
                    OR (tipo = 'reversion_canje' AND puntos > 0 AND movimiento_origen_id IS NOT NULL)
                ),
                ADD CONSTRAINT fidelidad_puntos_rango_chk CHECK (puntos >= -2147483647),
                ADD CONSTRAINT fidelidad_beneficio_chk CHECK (
                    (tipo = 'canje' AND beneficio_codigo IS NOT NULL AND beneficio_nombre IS NOT NULL)
                    OR (tipo <> 'canje' AND beneficio_codigo IS NULL AND beneficio_nombre IS NULL)
                )
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_fidelidad');
    }
};
