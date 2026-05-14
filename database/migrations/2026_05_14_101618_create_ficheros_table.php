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
        Schema::create('ficheros', function (Blueprint $table) {
            $table->id();
            $table->string('nombre_original');
            $table->string('ruta');
            $table->string('mime_type');
            $table->unsignedBigInteger('tamanyo');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ficheros');
    }
};
