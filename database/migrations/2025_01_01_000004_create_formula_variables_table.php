<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formula_variables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formula_id')->constrained()->cascadeOnDelete();
            $table->string('symbol', 10);                        // Z, p, q, e, N
            $table->string('name');                               // "Nivel de confianza", "Probabilidad de éxito"
            $table->text('description')->nullable();
            $table->decimal('default_value', 20, 10)->nullable(); // Valor por defecto (ej: 1.96 para Z al 95%)
            $table->boolean('is_population_size')->default(false);// true solo para N (se calcula automáticamente)
            $table->timestamps();

            $table->unique(['formula_id', 'symbol']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formula_variables');
    }
};
