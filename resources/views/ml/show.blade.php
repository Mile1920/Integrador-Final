@extends('layouts.app')
@section('title', 'Detalle de Análisis Inteligente')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header card-header-primary d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
                <div>
                    <h4 class="card-title mb-0">
                        <i class="fas fa-microchip"></i> Detalle de Análisis #{{ $analysis->id }}
                    </h4>
                    <p class="card-category mb-0">
                        Consulta completa (solo lectura) · {{ $analysis->algorithm }}
                    </p>
                </div>
                <div>
                    <a href="{{ route('ml.index') }}" class="btn btn-outline-light btn-sm m-0">
                        <i class="fas fa-arrow-left"></i> Volver al módulo ML
                    </a>
                </div>
            </div>

            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-lg-6 mb-3">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0"><i class="fas fa-info-circle"></i> Resultado de Machine Learning</h5>
                            </div>
                            <div class="card-body">
                                <div class="detail-kv-list">
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Fecha y Hora de Análisis</span>
                                        <span class="detail-kv-value">{{ optional($analysis->analyzed_at)->format('d/m/Y H:i:s') }}</span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Fecha del Registro Original</span>
                                        <span class="detail-kv-value">{{ $analysis->recorded_at ? $analysis->recorded_at->format('d/m/Y H:i') : 'No registrada' }}</span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Fuente / Ámbito</span>
                                        <span class="detail-kv-value">
                                            {{ \App\Services\MachineLearningService::SOURCE_LABELS[$analysis->source_type] ?? $analysis->source_type }}
                                            <span class="badge badge-{{ $analysis->origin_scope === 'porco_sensors' ? 'info' : 'secondary' }} ml-1">
                                                {{ $analysis->origin_scope === 'porco_sensors' ? 'Sensores Porco Illapa' : 'Experimental Kaggle / UCI' }}
                                            </span>
                                        </span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Área Relacionada</span>
                                        <span class="detail-kv-value">{{ $analysis->area->nombre ?? 'Sin área local asociada (fuente externa)' }}</span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Clasificación Isolation Forest</span>
                                        <span class="detail-kv-value">
                                            <span class="badge badge-{{ $analysis->ml_prediction === -1 ? 'danger' : 'success' }}">
                                                {{ $analysis->ml_prediction === -1 ? 'Anómala (-1)' : 'Normal (1)' }}
                                            </span>
                                        </span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Puntuación de Anomalía</span>
                                        <span class="detail-kv-value"><code>{{ number_format($analysis->anomaly_score, 6) }}</code> (indicador relativo)</span>
                                    </div>
                                    @if($analysis->latitude !== null && $analysis->longitude !== null)
                                        <div class="detail-kv-item">
                                            <span class="detail-kv-label">Ubicación Geográfica</span>
                                            <span class="detail-kv-value">{{ $analysis->latitude }}, {{ $analysis->longitude }}</span>
                                        </div>
                                    @endif
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Estado de Seguimiento</span>
                                        <span class="detail-kv-value">{{ $analysis->status }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6 mb-3">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0"><i class="fas fa-shield-alt"></i> Evaluación del Sistema Experto</h5>
                            </div>
                            <div class="card-body">
                                @php $expert = $analysis->expert_evaluation ?? []; @endphp
                                <div class="detail-kv-list mb-3">
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Estado del Sistema Experto</span>
                                        <span class="detail-kv-value">{{ $analysis->expert_status ?? ($expert['status'] ?? 'NO_EVALUADO') }}</span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Nivel de Atención</span>
                                        <span class="detail-kv-value">{{ ucfirst($analysis->attention_level) }}</span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Prioridad de Regla Validada</span>
                                        <span class="detail-kv-value">{{ !empty($expert['priority_over_ml']) ? 'Sí (prevalece sobre ML)' : 'No aplica (sin umbrales validados)' }}</span>
                                    </div>
                                </div>

                                <p class="mb-2"><strong>Descripción:</strong> {{ $analysis->description }}</p>
                                <p class="mb-2"><strong>Observaciones técnicas:</strong> {{ $analysis->technical_notes }}</p>
                                @if(!empty($expert['statistical_only_warning']))
                                    <div class="alert alert-warning mb-0">{{ $expert['statistical_only_warning'] }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="fas fa-list"></i> Variables Analizadas y Valores Registrados</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <h6>Parámetros y Configuración del Modelo</h6>
                                <div class="detail-kv-list">
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Algoritmo</span>
                                        <span class="detail-kv-value">{{ $analysis->algorithm ?: 'IsolationForest' }}</span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">UUID / Hash</span>
                                        <span class="detail-kv-value"><code>{{ $analysis->analysis_uuid ?: substr($analysis->record_hash, 0, 16) }}</code></span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Árboles / Contaminación</span>
                                        <span class="detail-kv-value">
                                            <code>n_estimators={{ $sourceMetrics['selected_configuration']['n_estimators'] ?? 200 }}</code> ·
                                            <code>c={{ $sourceMetrics['selected_configuration']['contamination'] ?? 0.02 }}</code>
                                        </span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Variables Desviadas</span>
                                        <span class="detail-kv-value">{{ !empty($analysis->contributing_variables) ? implode(', ', $analysis->contributing_variables) : 'Ninguna' }}</span>
                                    </div>
                                    @if(!empty($relatedRun))
                                        <div class="detail-kv-item">
                                            <span class="detail-kv-label">Corrida Asociada</span>
                                            <span class="detail-kv-value"><code>{{ $relatedRun->run_code }}</code> ({{ $relatedRun->total_records }} reg.)</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <h6>Variables Procesadas (Modelo)</h6>
                                <pre class="p-3 rounded" style="background: var(--bg); color: var(--text); border: 1px solid var(--border); overflow-x: auto;">{{ json_encode($analysis->processed_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </div>
                            <div class="col-md-4 mb-3">
                                <h6>Registro Original Recibido</h6>
                                <pre class="p-3 rounded" style="background: var(--bg); color: var(--text); border: 1px solid var(--border); overflow-x: auto;">{{ json_encode($analysis->raw_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
