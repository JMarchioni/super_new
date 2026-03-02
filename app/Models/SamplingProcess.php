<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SamplingProcess extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'month',
        'year',
        'description',
        'status',
        'original_filename',
        'file_path',
        'total_records',
        'created_by',
    ];

    protected $casts = [
        'month'         => 'integer',
        'year'          => 'integer',
        'total_records' => 'integer',
    ];

    // ── Constantes de estado ────────────────────────────────

    const STATUS_PENDING    = 'pending';
    const STATUS_LOADED     = 'loaded';
    const STATUS_CALCULATED = 'calculated';

    // ── Relaciones ──────────────────────────────────────────

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function expenseRecords(): HasMany
    {
        return $this->hasMany(ExpenseRecord::class);
    }

    public function sampleExecutions(): HasMany
    {
        return $this->hasMany(SampleExecution::class);
    }

    // ── Accessors ───────────────────────────────────────────

    public function getPeriodLabelAttribute(): string
    {
        $months = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];

        return ($months[$this->month] ?? $this->month) . ' ' . $this->year;
    }

    // ── Métodos ─────────────────────────────────────────────

    /**
     * Cuenta registros por rubro para este proceso.
     * Retorna array [rubro_id => count]
     */
    public function recordCountsByRubro(): array
    {
        return $this->expenseRecords()
            ->selectRaw('rubro_id, COUNT(*) as total')
            ->groupBy('rubro_id')
            ->pluck('total', 'rubro_id')
            ->toArray();
    }
}
