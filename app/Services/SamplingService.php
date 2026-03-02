<?php

namespace App\Services;

use App\Models\ExpenseRecord;
use App\Models\Formula;
use App\Models\SampleExecution;
use App\Models\SampleExecutionRecord;
use App\Models\SampleExecutionRubro;
use App\Models\SampleExecutionVariable;
use App\Models\SamplingProcess;
use Illuminate\Support\Facades\DB;

class SamplingService
{
    public function __construct(
        private FormulaEvaluator $formulaEvaluator
    ) {}

    /**
     * Ejecuta el cálculo completo de muestra para un proceso.
     *
     * @param  SamplingProcess  $process
     * @param  Formula          $formula
     * @param  array            $variableValues  ['Z' => 1.96, 'p' => 0.5, 'q' => 0.5, 'e' => 0.10]
     * @param  float            $extremeThreshold  Umbral para criterio 2 (ej: 50000000)
     * @param  int|null         $seed
     * @param  int|null         $executedBy
     * @return SampleExecution
     */
    public function execute(
        SamplingProcess $process,
        Formula $formula,
        array $variableValues,
        float $extremeThreshold = 50000000,
        ?int $seed = null,
        ?int $executedBy = null
    ): SampleExecution {
        $seed = $seed ?? random_int(1, 2147483647);

        return DB::transaction(function () use ($process, $formula, $variableValues, $extremeThreshold, $seed, $executedBy) {

            // 1. Crear registro de ejecución
            $execution = SampleExecution::create([
                'sampling_process_id' => $process->id,
                'formula_id'          => $formula->id,
                'execution_number'    => SampleExecution::nextExecutionNumber($process->id),
                'seed'                => $seed,
                'extreme_threshold'   => $extremeThreshold,
                'status'              => SampleExecution::STATUS_COMPLETED,
                'executed_by'         => $executedBy,
                'executed_at'         => now(),
            ]);

            // 2. Guardar snapshot de variables usadas
            $formulaVariables = $formula->variables()->where('is_population_size', false)->get();
            foreach ($formulaVariables as $fv) {
                SampleExecutionVariable::create([
                    'sample_execution_id' => $execution->id,
                    'symbol'              => $fv->symbol,
                    'name'                => $fv->name,
                    'value'               => $variableValues[$fv->symbol] ?? $fv->default_value,
                ]);
            }

            // 3. Contar registros por rubro
            $countsByRubro = $process->recordCountsByRubro();

            // 4. Calcular n por rubro y seleccionar registros
            foreach ($countsByRubro as $rubroId => $populationSize) {
                if ($populationSize === 0) {
                    continue;
                }

                // Construir variables para la fórmula
                $evalVars = array_merge($variableValues, ['N' => $populationSize]);

                // Calcular tamaño de muestra
                $sampleSize = $this->formulaEvaluator->evaluate($formula, $evalVars);

                // Seleccionar registros (aleatorio + extremos)
                $result = $this->selectRecordsForRubro(
                    $execution,
                    $process,
                    $rubroId,
                    $sampleSize,
                    $seed,
                    $extremeThreshold
                );

                // Guardar resultado por rubro
                SampleExecutionRubro::create([
                    'sample_execution_id' => $execution->id,
                    'rubro_id'            => $rubroId,
                    'population_size'     => $populationSize,
                    'sample_size'         => $sampleSize,
                    'extreme_count'       => $result['extreme_count'],
                    'total_sample'        => $result['total_sample'],
                ]);
            }

            // 5. Actualizar estado del proceso
            $process->update(['status' => SamplingProcess::STATUS_CALCULATED]);

            return $execution->load(['variables', 'rubros.rubro', 'records']);
        });
    }

    /**
     * Asigna aleatorios, aplica criterio 1 (aleatorio) y criterio 2 (extremos).
     *
     * @return array ['extreme_count' => int, 'total_sample' => int]
     */
    private function selectRecordsForRubro(
        SampleExecution $execution,
        SamplingProcess $process,
        int $rubroId,
        int $sampleSize,
        int $seed,
        float $extremeThreshold
    ): array {
        // Obtener registros del rubro con su monto
        $records = $process->expenseRecords()
            ->where('rubro_id', $rubroId)
            ->orderBy('correlative')
            ->get(['id', 'correlative', 'monto']);

        // Generar aleatorios reproducibles
        mt_srand($seed + $rubroId);

        $recordsWithRandom = $records->map(function ($record) {
            return [
                'expense_record_id' => $record->id,
                'monto'             => (float) $record->monto,
                'random_value'      => mt_rand() / mt_getrandmax(),
            ];
        });

        // Ordenar por random_value descendente
        $sorted = $recordsWithRandom->sortByDesc('random_value')->values();

        // Determinar criterios para cada registro
        $extremeCount = 0;
        $inserts = [];

        foreach ($sorted as $index => $item) {
            $order = $index + 1;

            // Criterio 1: aleatorio (los primeros n)
            $isRandom = $order <= $sampleSize;

            // Criterio 2: extremo (monto >= threshold o <= -threshold)
            $isExtreme = abs($item['monto']) >= $extremeThreshold;

            // Determinar si es seleccionado y por qué criterio
            $isSelected = $isRandom || $isExtreme;
            $criteria = null;

            if ($isRandom && $isExtreme) {
                $criteria = SampleExecutionRecord::CRITERIA_BOTH;
            } elseif ($isRandom) {
                $criteria = SampleExecutionRecord::CRITERIA_RANDOM;
            } elseif ($isExtreme) {
                $criteria = SampleExecutionRecord::CRITERIA_EXTREME;
            }

            if ($isExtreme) {
                $extremeCount++;
            }

            $inserts[] = [
                'sample_execution_id' => $execution->id,
                'expense_record_id'   => $item['expense_record_id'],
                'rubro_id'            => $rubroId,
                'random_value'        => $item['random_value'],
                'random_order'        => $order,
                'is_selected'         => $isSelected,
                'selection_criteria'  => $criteria,
                'created_at'          => now(),
                'updated_at'          => now(),
            ];
        }

        // Insertar en chunks
        foreach (array_chunk($inserts, 500) as $chunk) {
            SampleExecutionRecord::insert($chunk);
        }

        // Calcular total_sample: n aleatorios + extremos que NO estaban en la muestra aleatoria
        $extremeOnlyCount = collect($inserts)
            ->where('selection_criteria', SampleExecutionRecord::CRITERIA_EXTREME)
            ->count();

        $totalSample = $sampleSize + $extremeOnlyCount;

        return [
            'extreme_count' => $extremeOnlyCount,
            'total_sample'  => $totalSample,
        ];
    }
}
