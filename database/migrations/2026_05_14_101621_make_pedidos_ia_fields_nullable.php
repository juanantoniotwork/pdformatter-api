<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('nombre_cliente')->nullable()->change();
            $table->string('nombre_empresa')->nullable()->change();
            $table->date('fecha_pedido')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('pedidos', function (Blueprint $table) {
            $table->string('nombre_cliente')->nullable(false)->change();
            $table->string('nombre_empresa')->nullable(false)->change();
            $table->date('fecha_pedido')->nullable(false)->change();
        });
    }
};
