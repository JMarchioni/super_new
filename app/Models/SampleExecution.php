<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SampleExecution extends Model
{
    protected $fillable = [
        'sampling_process_id',
        'formula_id',
        'execution_number',
        'seed',
        'extreme_threshold',
        'status',
        'notes',
        'executed_by',
        'executed_at',
    ];

    protected $casts = [
        'execution_number'  => 'integer',
        'seed'              => 'integer',
        'extreme_threshold' => 'decimal:2',
        'executed_at'       => 'datetime',
    ];

    const STATUS_COMPLETED = 'completed';
    const STATUS_DISCARDED = 'discarded';

    // ── Relaciones ──────────────────────────────────────────

    public function samplingProcess(): BelongsTo
    {
        return $this->belongsTo(SamplingProcess::class);
    }

    public function formula(): BelongsTo
    {
        return $this->belongsTo(Formula::class);
    }

    public function executor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executed_by');
    }

    public function variables(): HasMany
    {
        return $this->hasMany(SampleExecutionVariable::class);
    }

    public function rubros(): HasMany
    {
        return $this->hasMany(SampleExecutionRubro::class);
    }

    public function records(): HasMany
    {
        return $this->hasMany(SampleExecutionRecord::class);
    }

    // ── Métodos ─────────────────────────────────────────────

    public function selectedRecords(): HasMany
    {
        return $this->records()->where('is_selected', true);
    }

    public function selectedRecordsByRubro(int $rubroId): HasMany
    {
        return $this->selectedRecords()->where('rubro_id', $rubroId);
    }

    public static function nextExecutionNumber(int $samplingProcessId): int
    {
        return (int) static::where('sampling_process_id', $samplingProcessId)->max('execution_number') + 1;
    }
}
