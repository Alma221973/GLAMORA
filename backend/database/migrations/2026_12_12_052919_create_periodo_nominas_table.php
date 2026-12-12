<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periodos_nomina', function (Blueprint $table) {
            $table->id();
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->string('estado', 12)->default('abierto');
            $table->dateTime('cerrado_at')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['fecha_inicio', 'fecha_fin']);
            $table->index(['estado', 'fecha_inicio']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                ALTER TABLE periodos_nomina
                ADD CONSTRAINT periodos_nomina_fechas_chk CHECK (fecha_inicio <= fecha_fin),
                ADD CONSTRAINT periodos_nomina_estado_chk CHECK ((estado = 'abierto' AND cerrado_at IS NULL)
                    OR (estado = 'cerrado' AND cerrado_at IS NOT NULL))
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('periodos_nomina');
    }
};
