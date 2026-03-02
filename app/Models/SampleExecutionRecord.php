<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SampleExecutionRecord extends Model
{
    protected $fillable = [
        'sample_execution_id',
        'expense_record_id',
        'rubro_id',
        'random_value',
        'random_order',
        'is_selected',
        'selection_criteria',
    ];

    protected $casts = [
        'random_value' => 'decimal:18',
        'random_order' => 'integer',
        'is_selected'  => 'boolean',
    ];

    // Constantes de criterio
    const CRITERIA_RANDOM  = 'random';
    const CRITERIA_EXTREME = 'extreme';
    const CRITERIA_BOTH    = 'both';

    // ── Relaciones ──────────────────────────────────────────

    public function sampleExecution(): BelongsTo
    {
        return $this->belongsTo(SampleExecution::class);
    }

    public function expenseRecord(): BelongsTo
    {
        return $this->belongsTo(ExpenseRecord::class);
    }

    public function rubro(): BelongsTo
    {
        return $this->belongsTo(Rubro::class);
    }

    // ── Helpers ─────────────────────────────────────────────

    public function getCriteriaLabelAttribute(): string
    {
        return match ($this->selection_criteria) {
            self::CRITERIA_RANDOM  => 'Aleatorio',
            self::CRITERIA_EXTREME => 'Extremo',
            self::CRITERIA_BOTH    => 'Ambos',
            default                => '-',
        };
    }
}
