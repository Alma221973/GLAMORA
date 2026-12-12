<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalles_reservacion', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservacion_id')->constrained('reservaciones')->restrictOnDelete();
            $table->foreignId('servicio_id')->constrained('servicios')->restrictOnDelete();
            $table->foreignId('empleado_id')->constrained('empleados')->restrictOnDelete();
            $table->unsignedSmallInteger('orden');
            $table->dateTime('inicio_at');
            $table->dateTime('fin_at');
            $table->decimal('precio_acordado', 10, 2);
            $table->unsignedSmallInteger('duracion_minutos');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['reservacion_id', 'orden']);
            $table->index(['empleado_id', 'inicio_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalles_reservacion');
    }
};
