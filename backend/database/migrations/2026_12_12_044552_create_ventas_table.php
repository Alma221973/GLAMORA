<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ventas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes');
            $table->foreignId('pedido_id')->nullable()->unique()->constrained('pedidos');
            $table->foreignId('reservacion_id')->nullable()->unique()->constrained('reservaciones');
            $table->string('estado', 15)->default('borrador');
            $table->decimal('total', 12, 2)->default(0);
            $table->dateTime('vendida_at')->nullable();
            $table->uuid('clave_solicitud')->unique();
            $table->char('huella_solicitud', 64);
            $table->string('motivo_anulacion', 255)->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['estado', 'vendida_at']);
            $table->index(['cliente_id', 'vendida_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                ALTER TABLE ventas
                ADD CONSTRAINT ventas_origen_chk CHECK (pedido_id IS NULL OR (reservacion_id IS NULL AND estado <> 'borrador')),
                ADD CONSTRAINT ventas_estado_chk CHECK ((estado = 'borrador' AND vendida_at IS NULL AND total >= 0 AND motivo_anulacion IS NULL)
                    OR (estado = 'finalizada' AND vendida_at IS NOT NULL AND total > 0 AND motivo_anulacion IS NULL)
                    OR (estado = 'anulada' AND vendida_at IS NOT NULL AND total > 0 AND motivo_anulacion IS NOT NULL))
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas');
    }
};
