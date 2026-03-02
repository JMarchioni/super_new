<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sample_execution_variables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sample_execution_id')->constrained()->cascadeOnDelete();
            $table->string('symbol', 10);                        // Z, p, q, e
            $table->string('name');                               // Nombre descriptivo
            $table->decimal('value', 20, 10);                    // Valor usado en esta ejecución
            $table->timestamps();

            $table->unique(['sample_execution_id', 'symbol'], 'sev_execution_symbol_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sample_execution_variables');
    }
};
