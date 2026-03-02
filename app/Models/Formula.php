<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Formula extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'expression',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // ── Relaciones ──────────────────────────────────────────

    public function variables(): HasMany
    {
        return $this->hasMany(FormulaVariable::class);
    }

    public function sampleExecutions(): HasMany
    {
        return $this->hasMany(SampleExecution::class);
    }

    // ── Scopes ──────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
