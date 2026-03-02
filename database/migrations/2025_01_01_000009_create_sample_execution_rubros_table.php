<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sample_execution_rubros', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sample_execution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rubro_id')->constrained();
            $table->integer('population_size');                   // N del rubro
            $table->integer('sample_size');                       // n calculado
            $table->timestamps();

            $table->unique(['sample_execution_id', 'rubro_id'], 'ser_execution_rubro_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sample_execution_rubros');
    }
};
