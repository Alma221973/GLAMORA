<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes');
            $table->string('estado', 20)->default('pendiente_retiro');
            $table->decimal('total', 12, 2);
            $table->uuid('clave_solicitud');
            $table->char('huella_solicitud', 64);
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['cliente_id', 'clave_solicitud']);
            $table->index(['cliente_id', 'created_at']);
            $table->index(['estado', 'created_at']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(<<<'SQL'
                ALTER TABLE pedidos
                ADD CONSTRAINT pedidos_total_chk CHECK (total > 0),
                ADD CONSTRAINT pedidos_estado_chk CHECK (estado IN ('pendiente_retiro', 'listo_retiro', 'recogido', 'cancelado'))
                SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
