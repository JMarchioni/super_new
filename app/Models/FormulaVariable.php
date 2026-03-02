<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormulaVariable extends Model
{
    protected $fillable = [
        'formula_id',
        'symbol',
        'name',
        'description',
        'default_value',
        'is_population_size',
    ];

    protected $casts = [
        'default_value'      => 'decimal:10',
        'is_population_size' => 'boolean',
    ];

    // ── Relaciones ──────────────────────────────────────────

    public function formula(): BelongsTo
    {
        return $this->belongsTo(Formula::class);
    }
}
