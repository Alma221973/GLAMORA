<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_id')->constrained('ventas');
            $table->string('metodo', 20);
            $table->string('tipo', 12);
            $table->decimal('monto', 12, 2);
            $table->dateTime('registrado_at');
            $table->foreignId('pago_origen_id')->nullable()->unique();
            $table->uuid('clave_solicitud');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['id', 'venta_id']);
            $table->unique(['venta_id', 'clave_solicitud']);
            $table->foreign(['pago_origen_id', 'venta_id'])->references(['id', 'venta_id'])->on('pagos');
            $table->index(['metodo', 'registrado_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                ALTER TABLE pagos
                ADD CONSTRAINT pagos_origen_chk CHECK ((tipo = 'cobro' AND pago_origen_id IS NULL)
                    OR (tipo = 'reversion' AND pago_origen_id IS NOT NULL)),
                ADD CONSTRAINT pagos_monto_chk CHECK (monto > 0),
                ADD CONSTRAINT pagos_metodo_chk CHECK (metodo IN ('efectivo', 'tarjeta', 'transferencia'))
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
