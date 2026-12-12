<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usos_beneficio_cumpleanos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes');
            $table->foreignId('venta_id')->unique()->constrained('ventas');
            $table->unsignedSmallInteger('anio');
            $table->string('beneficio_codigo', 40);
            $table->string('beneficio_nombre', 120);
            $table->string('estado', 12)->default('usado');
            $table->dateTime('usado_at');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['cliente_id', 'anio']);
            $table->index(['estado', 'usado_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                ALTER TABLE usos_beneficio_cumpleanos
                ADD CONSTRAINT cumpleanos_estado_chk CHECK (estado IN ('usado', 'anulado'))
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('usos_beneficio_cumpleanos');
    }
};
