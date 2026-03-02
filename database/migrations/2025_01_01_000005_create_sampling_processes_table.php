<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sampling_processes', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('month');                       // 1-12
            $table->smallInteger('year');                         // 2025, 2026...
            $table->string('description')->nullable();           // Descripción opcional
            $table->string('status')->default('pending');        // pending, loaded, calculated
            $table->string('original_filename')->nullable();     // Nombre original del Excel
            $table->string('file_path')->nullable();             // Ruta almacenada del Excel
            $table->integer('total_records')->default(0);        // Total de registros cargados
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['month', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sampling_processes');
    }
};
