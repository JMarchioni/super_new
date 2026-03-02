<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SampleExecutionRubro extends Model
{
    protected $fillable = [
        'sample_execution_id',
        'rubro_id',
        'population_size',
        'sample_size',
        'extreme_count',
        'total_sample',
    ];

    protected $casts = [
        'population_size' => 'integer',
        'sample_size'     => 'integer',
        'extreme_count'   => 'integer',
        'total_sample'    => 'integer',
    ];

    // ── Relaciones ──────────────────────────────────────────

    public function sampleExecution(): BelongsTo
    {
        return $this->belongsTo(SampleExecution::class);
    }

    public function rubro(): BelongsTo
    {
        return $this->belongsTo(Rubro::class);
    }
}
