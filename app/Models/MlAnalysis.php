<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MlAnalysis extends Model
{
    protected $table = 'ml_analyses';

    protected $fillable = [
        'analysis_uuid',
        'record_hash',
        'source_type',
        'origin_scope',
        'algorithm',
        'area_id',
        'sensor_data_id',
        'user_id',
        'recorded_at',
        'analyzed_at',
        'latitude',
        'longitude',
        'ml_prediction',
        'classification',
        'anomaly_score',
        'variables_analyzed',
        'raw_values',
        'processed_values',
        'contributing_variables',
        'expert_status',
        'attention_level',
        'expert_evaluation',
        'status',
        'description',
        'technical_notes',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'analyzed_at' => 'datetime',
        'latitude' => 'float',
        'longitude' => 'float',
        'ml_prediction' => 'integer',
        'anomaly_score' => 'float',
        'variables_analyzed' => 'array',
        'raw_values' => 'array',
        'processed_values' => 'array',
        'contributing_variables' => 'array',
        'expert_evaluation' => 'array',
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function sensorData(): BelongsTo
    {
        return $this->belongsTo(SensorData::class, 'sensor_data_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
