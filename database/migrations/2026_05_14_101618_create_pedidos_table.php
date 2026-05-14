<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empleado_id')->constrained('empleados')->cascadeOnDelete();
            $table->foreignId('fichero_id')->nullable()->constrained('ficheros')->nullOnDelete();
            $table->string('nombre_cliente');
            $table->string('nombre_empresa');
            $table->date('fecha_pedido');
            $table->enum('estado', ['pendiente', 'procesado', 'error'])->default('pendiente');
            $table->text('ia_raw_response')->nullable();
            $table->timestamp('confirmado_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
