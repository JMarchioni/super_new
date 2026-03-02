<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sample_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sampling_process_id')->constrained()->cascadeOnDelete();
            $table->foreignId('formula_id')->constrained();
            $table->integer('execution_number');                  // 1, 2, 3... por proceso
            $table->unsignedBigInteger('seed');                  // Semilla para reproducibilidad
            $table->string('status')->default('completed');       // completed, discarded
            $table->text('notes')->nullable();                    // Notas del auditor
            $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('executed_at');
            $table->timestamps();

            $table->unique(['sampling_process_id', 'execution_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sample_executions');
    }
};
