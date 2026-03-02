<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sample_execution_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sample_execution_id')->constrained()->cascadeOnDelete();
            $table->foreignId('expense_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rubro_id')->constrained();
            $table->decimal('random_value', 20, 18);             // Valor aleatorio asignado (0-1)
            $table->integer('random_order');                      // Posición tras ordenar por random_value desc
            $table->boolean('is_selected')->default(false);       // true si quedó dentro de n
            $table->timestamps();

            $table->index(['sample_execution_id', 'rubro_id', 'is_selected'], 'ser_exec_rubro_selected_idx');
            $table->unique(['sample_execution_id', 'expense_record_id'], 'ser_exec_record_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sample_execution_records');
    }
};
