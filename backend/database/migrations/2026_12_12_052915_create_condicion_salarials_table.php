<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('condiciones_salariales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados');
            $table->date('vigente_desde');
            $table->decimal('salario_por_periodo', 12, 2);
            $table->decimal('porcentaje_comision', 5, 2)->default(0);
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['empleado_id', 'vigente_desde']);
            $table->unique(['id', 'empleado_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                ALTER TABLE condiciones_salariales
                ADD CONSTRAINT condiciones_importes_chk CHECK (salario_por_periodo >= 0 AND porcentaje_comision BETWEEN 0 AND 100)
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('condiciones_salariales');
    }
};
