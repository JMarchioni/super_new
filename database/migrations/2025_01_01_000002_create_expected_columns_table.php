<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expected_columns', function (Blueprint $table) {
            $table->id();
            $table->string('name');                              // Nombre exacto que debe tener en el Excel
            $table->string('internal_key');                      // clave interna snake_case (ej: c_costo, monto)
            $table->smallInteger('position');                    // Orden esperado (1, 2, 3...)
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['position']);
            $table->unique(['internal_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expected_columns');
    }
};
