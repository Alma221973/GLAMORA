<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('valoraciones_servicio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservacion_id')->constrained('reservaciones');
            $table->foreignId('servicio_id')->constrained('servicios');
            $table->unsignedTinyInteger('estrellas');
            $table->string('comentario', 500)->nullable();
            $table->string('estado', 12)->default('pendiente');
            $table->string('motivo_moderacion', 255)->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['reservacion_id', 'servicio_id']);
            $table->index(['servicio_id', 'estado', 'created_at']);
            $table->index(['estado', 'created_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                ALTER TABLE valoraciones_servicio
                ADD CONSTRAINT valoraciones_estrellas_chk CHECK (estrellas BETWEEN 1 AND 5),
                ADD CONSTRAINT valoraciones_estado_chk CHECK (estado IN ('pendiente', 'publicada', 'oculta')),
                ADD CONSTRAINT valoraciones_motivo_chk CHECK (
                    estado <> 'oculta' OR (motivo_moderacion IS NOT NULL AND CHAR_LENGTH(TRIM(motivo_moderacion)) > 0)
                )
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('valoraciones_servicio');
    }
};
