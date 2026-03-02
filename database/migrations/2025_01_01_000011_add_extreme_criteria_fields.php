<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Umbral de extremos usado en cada ejecución (snapshot para auditoría)
        Schema::table('sample_executions', function (Blueprint $table) {
            $table->decimal('extreme_threshold', 20, 2)->default(50000000)
                  ->after('seed')
                  ->comment('Umbral absoluto para criterio 2: monto >= threshold o <= -threshold');
        });

        // Conteo de extremos por rubro
        Schema::table('sample_execution_rubros', function (Blueprint $table) {
            $table->integer('extreme_count')->default(0)
                  ->after('sample_size')
                  ->comment('Cantidad de registros que cumplen criterio 2 (extremos)');
            $table->integer('total_sample')->default(0)
                  ->after('extreme_count')
                  ->comment('Total muestra = n aleatorio + extremos no incluidos en aleatorio');
        });

        // Criterio de selección por registro
        Schema::table('sample_execution_records', function (Blueprint $table) {
            $table->string('selection_criteria', 20)->nullable()
                  ->after('is_selected')
                  ->comment('random, extreme, both, o null si no fue seleccionado');
        });
    }

    public function down(): void
    {
        Schema::table('sample_executions', function (Blueprint $table) {
            $table->dropColumn('extreme_threshold');
        });

        Schema::table('sample_execution_rubros', function (Blueprint $table) {
            $table->dropColumn(['extreme_count', 'total_sample']);
        });

        Schema::table('sample_execution_records', function (Blueprint $table) {
            $table->dropColumn('selection_criteria');
        });
    }
};
