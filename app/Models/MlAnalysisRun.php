<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MlAnalysisRun extends Model
{
    protected $table = 'ml_analysis_runs';

    protected $fillable = [
        'run_code',
        'run_type',
        'algorithm',
        'source_type',
        'origin_scope',
        'area_id',
        'user_id',
        'total_records',
        'normal_count',
        'anomaly_count',
        'saved_count',
        'duplicate_count',
        'anomaly_rate',
        'execution_time_ms',
        'parameters',
        'metrics_snapshot',
        'status',
        'notes',
        'executed_at',
    ];

    protected $casts = [
        'total_records' => 'integer',
        'normal_count' => 'integer',
        'anomaly_count' => 'integer',
        'saved_count' => 'integer',
        'duplicate_count' => 'integer',
        'anomaly_rate' => 'float',
        'execution_time_ms' => 'integer',
        'parameters' => 'array',
        'metrics_snapshot' => 'array',
        'executed_at' => 'datetime',
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
