<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80)->unique();
            $table->string('descripcion')->nullable();
            $table->boolean('es_sistema')->default(false);
            $table->boolean('activo')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['activo', 'deleted_at']);
        });

        $roles = ['administrador', 'recepcionista_cajero', 'empleado', 'cliente'];
        $filas = [];
        foreach ($roles as $nombre) {
            $filas[] = [
                'nombre' => $nombre,
                'es_sistema' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        DB::table('roles')->insert($filas);
    }

    public function down(): void
    {
        if (DB::table('roles')->where('es_sistema', false)->exists()) {
            throw new RuntimeException('Existen roles personalizados. Conserva el catálogo.');
        }
        Schema::dropIfExists('roles');
    }
};
