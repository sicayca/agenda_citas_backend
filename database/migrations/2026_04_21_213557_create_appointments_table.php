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
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->string('cliente_nombre');
            $table->string('cliente_tlf');
            $table->date('dia_cita');
            $table->time('hora_cita');
            $table->text('notas_internas')->nullable();
            $table->enum('situacion', ['espera', 'validada', 'anulada'])->default('espera');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
