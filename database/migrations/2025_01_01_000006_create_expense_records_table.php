<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sampling_process_id')->constrained()->cascadeOnDelete();
            $table->foreignId('rubro_id')->constrained();
            $table->integer('correlative');                       // 1 a N, asignado al cargar
            $table->string('cod_sdep')->nullable();              // correlativo-comprobante-monto
            $table->string('egreso_ingreso')->nullable();        // N° comprobante contable
            $table->decimal('monto', 20, 2)->default(0);         // Monto del registro
            $table->string('detalle')->nullable();
            $table->date('fecha_comp')->nullable();
            $table->string('nombre_proveedor')->nullable();
            $table->jsonb('raw_data');                            // Todos los campos del Excel tal cual
            $table->timestamps();

            $table->unique(['sampling_process_id', 'correlative']);
            $table->index(['sampling_process_id', 'rubro_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_records');
    }
};
