<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SampleExecutionVariable extends Model
{
    protected $fillable = [
        'sample_execution_id',
        'symbol',
        'name',
        'value',
    ];

    protected $casts = [
        'value' => 'decimal:10',
    ];

    // ── Relaciones ──────────────────────────────────────────

    public function sampleExecution(): BelongsTo
    {
        return $this->belongsTo(SampleExecution::class);
    }
}
