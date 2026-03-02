<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseRecord extends Model
{
    protected $fillable = [
        'sampling_process_id',
        'rubro_id',
        'correlative',
        'cod_sdep',
        'egreso_ingreso',
        'monto',
        'detalle',
        'fecha_comp',
        'nombre_proveedor',
        'raw_data',
    ];

    protected $casts = [
        'monto'     => 'decimal:2',
        'fecha_comp' => 'date',
        'raw_data'  => 'array',
    ];

    // ── Relaciones ──────────────────────────────────────────

    public function samplingProcess(): BelongsTo
    {
        return $this->belongsTo(SamplingProcess::class);
    }

    public function rubro(): BelongsTo
    {
        return $this->belongsTo(Rubro::class);
    }

    public function sampleExecutionRecords(): HasMany
    {
        return $this->hasMany(SampleExecutionRecord::class);
    }

    // ── Métodos ─────────────────────────────────────────────

    /**
     * Genera el cod_sdep: correlativo-comprobante-monto
     */
    public static function buildCodSdep(int $correlative, ?string $egresoIngreso, $monto): string
    {
        return $correlative . '-' . ($egresoIngreso ?? '0') . '-' . $monto;
    }
}
