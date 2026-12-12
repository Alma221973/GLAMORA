<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auditorias_acceso', function (Blueprint $table) {
            $table->id();
            $table->foreignId('administrador_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('rol_id')->nullable()->constrained('roles')->restrictOnDelete();
            $table->string('accion', 100);
            $table->json('valores_anteriores')->nullable();
            $table->json('valores_nuevos')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['administrador_id', 'created_at']);
            $table->index(['usuario_id', 'created_at']);
            $table->index(['rol_id', 'created_at']);
            $table->index(['accion', 'created_at']);
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('auditorias_acceso')->exists()) {
            throw new RuntimeException('Hay historial de acceso. Se bloqueó la reversión.');
        }
        Schema::dropIfExists('auditorias_acceso');
    }
};
