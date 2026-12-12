<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nominas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periodo_nomina_id')->constrained('periodos_nomina');
            $table->foreignId('empleado_id')->constrained('empleados');
            $table->foreignId('condicion_salarial_id');
            $table->decimal('salario_base', 12, 2);
            $table->decimal('base_comisionable', 12, 2);
            $table->decimal('porcentaje_comision', 5, 2);
            $table->decimal('comision', 12, 2);
            $table->decimal('deducciones', 12, 2);
            $table->string('motivo_deduccion', 255)->nullable();
            $table->decimal('total_neto', 12, 2);
            $table->string('estado', 15)->default('borrador');
            $table->dateTime('pagado_at')->nullable();
            $table->foreignId('pagado_por')->nullable()->constrained('users');
            $table->uuid('clave_pago')->nullable()->unique();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign(['condicion_salarial_id', 'empleado_id'])
                ->references(['id', 'empleado_id'])->on('condiciones_salariales');
            $table->unique(['empleado_id', 'periodo_nomina_id']);
            $table->index(['periodo_nomina_id', 'estado']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                ALTER TABLE nominas
                ADD CONSTRAINT nominas_importes_chk CHECK (salario_base >= 0 AND base_comisionable >= 0
                    AND porcentaje_comision BETWEEN 0 AND 100 AND deducciones >= 0 AND total_neto >= 0
                    AND comision = ROUND(base_comisionable * porcentaje_comision / 100, 2)
                    AND total_neto = salario_base + comision - deducciones),
                ADD CONSTRAINT nominas_deduccion_chk CHECK (deducciones = 0 OR (motivo_deduccion IS NOT NULL AND CHAR_LENGTH(TRIM(motivo_deduccion)) > 0)),
                ADD CONSTRAINT nominas_estado_pago_chk CHECK (
                    (estado = 'pagada' AND total_neto > 0 AND pagado_at IS NOT NULL AND pagado_por IS NOT NULL AND clave_pago IS NOT NULL)
                    OR (estado IN ('borrador', 'aprobada', 'anulada', 'sin_saldo')
                        AND (estado <> 'sin_saldo' OR total_neto = 0)
                        AND pagado_at IS NULL AND pagado_por IS NULL AND clave_pago IS NULL)
                )
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nominas');
    }
};
