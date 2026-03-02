<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpectedColumn extends Model
{
    protected $fillable = [
        'name',
        'internal_key',
        'position',
        'is_required',
        'is_active',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'is_active'   => 'boolean',
    ];

    // ── Scopes ──────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('position');
    }
}
