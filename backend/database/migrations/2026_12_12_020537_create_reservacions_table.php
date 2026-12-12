<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $table->dateTime('inicio_at');
            $table->dateTime('fin_at');
            $table->string('estado', 20)->default('pendiente');
            $table->string('origen', 12);
            $table->uuid('clave_solicitud');
            $table->char('huella_solicitud', 64);
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['cliente_id', 'clave_solicitud']);
            $table->index(['cliente_id', 'inicio_at']);
            $table->index(['estado', 'inicio_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservaciones');
    }
};
