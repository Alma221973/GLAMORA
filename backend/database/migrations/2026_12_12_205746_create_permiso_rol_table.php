<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permiso_rol', function (Blueprint $table) {
            $table->foreignId('rol_id')->constrained('roles')->restrictOnDelete();
            $table->string('permiso', 100);
            $table->primary(['rol_id', 'permiso']);
            $table->index('permiso');
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('permiso_rol')->exists()) {
            throw new RuntimeException('Hay permisos asignados. Se bloqueó la reversión.');
        }
        Schema::dropIfExists('permiso_rol');
    }
};
