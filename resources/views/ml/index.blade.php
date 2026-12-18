@extends('layouts.app')
@section('title', 'Análisis Inteligente de Condiciones Mineras')

@push('styles')
<style>
/* ==========================================================================
   REDISEÑO PROFESIONAL DEL MÓDULO IA / ML – PORCO ILLAPA
   ========================================================================== */
.ml-header-bar {
    padding: 16px 22px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}

.ml-conn-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 11px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 600;
    background: rgba(15, 23, 42, 0.55);
    border: 1px solid rgba(255, 255, 255, 0.16);
    color: #f1f5f9;
}

.ml-conn-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: inline-block;
}

.ml-conn-dot.is-online {
    background-color: #22c55e;
    box-shadow: 0 0 8px rgba(34, 197, 94, 0.8);
}

.ml-conn-dot.is-offline {
    background-color: #ef4444;
    box-shadow: 0 0 8px rgba(239, 68, 68, 0.8);
}

/* Panel Principal de Filtros */
.ml-filter-card {
    background: color-mix(in srgb, var(--bg-card, #0f172a) 96%, transparent);
    border: 1px solid rgba(139, 92, 246, 0.28) !important;
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.22);
}

.ml-filter-section-title {
    font-size: 0.78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--text-secondary, #94a3b8);
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 7px;
}

/* A. Selección rápida de períodos */
.ml-quick-periods {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    padding-bottom: 16px;
    margin-bottom: 16px;
    border-bottom: 1px solid rgba(148, 163, 184, 0.16);
}

.ml-period-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 34px;
    padding: 0 14px;
    border-radius: 8px;
    font-size: 0.79rem;
    font-weight: 600;
    text-decoration: none !important;
    white-space: nowrap;
    transition: all 0.18s ease;
    border: 1px solid rgba(148, 163, 184, 0.28);
    background: rgba(15, 23, 42, 0.45);
    color: var(--text, #e2e8f0);
}

.ml-period-btn:hover {
    border-color: rgba(139, 92, 246, 0.65);
    background: rgba(139, 92, 246, 0.14);
    color: #ffffff;
}

.ml-period-btn.is-active {
    background: linear-gradient(135deg, #7c3aed, #2563eb);
    border-color: rgba(167, 139, 250, 0.85);
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(124, 58, 237, 0.35);
}

/* B. Cuadrícula de filtros avanzados */
.ml-field-group {
    display: flex;
    flex-direction: column;
    margin-bottom: 14px;
}

.ml-field-label {
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--text-secondary, #cbd5e1);
    margin-bottom: 6px;
    line-height: 1.2;
}

.ml-filter-card .form-control.ml-field-input {
    height: 38px !important;
    min-height: 38px !important;
    padding: 6px 12px !important;
    font-size: 0.84rem !important;
    line-height: 1.35 !important;
    border-radius: 8px !important;
    border: 1px solid rgba(148, 163, 184, 0.32) !important;
    background-color: rgba(15, 23, 42, 0.65) !important;
    color: var(--text, #f8fafc) !important;
    width: 100% !important;
    box-sizing: border-box !important;
}

.ml-filter-card .form-control.ml-field-input:focus {
    border-color: #8b5cf6 !important;
    box-shadow: 0 0 0 2px rgba(139, 92, 246, 0.22) !important;
}

.ml-filter-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding-top: 12px;
    margin-top: 4px;
    border-top: 1px solid rgba(148, 163, 184, 0.16);
}

/* Tarjetas KPI Resumen Estadístico */
.ml-kpi-card {
    border-radius: 11px;
    border: 1px solid rgba(148, 163, 184, 0.18);
    transition: transform 0.18s ease;
}

.ml-section-heading {
    font-size: 0.92rem;
    font-weight: 700;
    letter-spacing: 0.01em;
    color: var(--text, #f8fafc);
}

@media (max-width: 767.98px) {
    .ml-quick-periods {
        flex-wrap: nowrap;
        overflow-x: auto;
        padding-bottom: 12px;
        -webkit-overflow-scrolling: touch;
    }
    .ml-filter-footer {
        flex-direction: column;
        align-items: stretch;
    }
}
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <!-- 1. ENCABEZADO Y ESTADO DE CONEXIONES -->
            <div class="card-header card-header-primary ml-header-bar d-flex align-items-center justify-content-between flex-wrap" style="gap: 14px;">
                <div>
                    <h4 class="card-title mb-1 font-weight-bold">
                        <i class="fas fa-microchip mr-1"></i> Análisis Inteligente de Condiciones Mineras
                    </h4>
                    <p class="card-category mb-0" style="font-size: 0.86rem; opacity: 0.92;">
                        Centro integral de análisis estadístico, detección de anomalías y evaluación de condiciones mineras
                    </p>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                    @php
                        $mlState = $health['state'] ?? (($health['online'] ?? false) ? 'connected' : 'disconnected');
                        $mlDotClass = $mlState === 'connected' ? 'is-online' : ($mlState === 'starting' ? 'is-starting' : 'is-offline');
                        $mlLabel = $health['label'] ?? (($health['online'] ?? false) ? 'Conectado' : 'Desconectado');
                    @endphp
                    <span class="ml-conn-pill" id="mlConnPill" title="Estado del microservicio Python FastAPI">
                        <span class="ml-conn-dot {{ $mlDotClass }}" id="mlConnDot" style="{{ $mlState === 'starting' ? 'background:#f59e0b;' : '' }}"></span>
                        <span id="mlConnText">Servicio ML: {{ $mlLabel }}</span>
                    </span>
                    <span class="ml-conn-pill" title="Estado de conexión con la base de datos">
                        <span class="ml-conn-dot {{ ($dbStatus['online'] ?? true) ? 'is-online' : 'is-offline' }}"></span>
                        Base de datos PostgreSQL: {{ ($dbStatus['online'] ?? true) ? 'Conectada' : 'Desconectada' }}
                    </span>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-light btn-sm m-0" style="height: 32px; display: inline-flex; align-items: center;">
                        <i class="fas fa-arrow-left mr-1"></i> Volver al Dashboard
                    </a>
                </div>
            </div>

            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if(!empty($dateFilterError))
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle mr-1"></i> {{ $dateFilterError }}
                    </div>
                @endif
                <div id="mlServiceBanner" class="alert {{ ($health['state'] ?? '') === 'starting' ? 'alert-warning' : 'alert-danger' }}" style="display: {{ !($health['online'] ?? false) ? 'block' : 'none' }};">
                    <i class="fas {{ ($health['state'] ?? '') === 'starting' ? 'fa-spinner fa-spin' : 'fa-exclamation-circle' }} mr-1" id="mlServiceBannerIcon"></i>
                    <span id="mlServiceBannerText">
                        @if(($health['state'] ?? '') === 'starting')
                            Iniciando servicio Python de Machine Learning automáticamente... El estado se actualizará en unos segundos.
                        @elseif(!empty($health['error']))
                            {{ $health['label'] ?? 'Desconectado' }}: {{ $health['error'] }}
                        @else
                            Servicio Python de Machine Learning desconectado. Intentando reconectar automáticamente...
                        @endif
                    </span>
                </div>

                <!-- =========================================================================
                     2 & 3. PANEL DE FILTROS (SELECCIÓN RÁPIDA DE PERÍODOS + FILTROS AVANZADOS)
                     ========================================================================= -->
                <div class="card ml-filter-card mb-4">
                    <div class="card-body p-3 p-md-4">
                        <!-- A. Selección rápida de períodos -->
                        <div class="ml-filter-section-title">
                            <i class="fas fa-clock text-info"></i> A. Selección rápida de períodos
                        </div>
                        <div class="ml-quick-periods" role="group" aria-label="Selección rápida de períodos">
                            @php
                                $quickPeriodButtons = [
                                    'hoy' => 'Hoy',
                                    'ayer' => 'Ayer',
                                    'ultimos_7_dias' => 'Últimos 7 días',
                                    'ultimos_15_dias' => 'Últimos 15 días',
                                    'ultimos_30_dias' => 'Últimos 30 días',
                                    'esta_semana' => 'Esta semana',
                                    'semana_anterior' => 'Semana anterior',
                                    'este_mes' => 'Este mes',
                                    'mes_anterior' => 'Mes anterior',
                                    'este_anio' => 'Este año',
                                    'all' => 'Todo el histórico',
                                ];
                            @endphp
                            @foreach($quickPeriodButtons as $pKey => $pText)
                                <a href="{{ route('ml.index', array_merge(request()->except(['fecha_inicio', 'fecha_fin', 'page']), ['period_preset' => $pKey])) }}"
                                   class="ml-period-btn {{ ($resolvedPeriod['preset'] ?? 'all') === $pKey ? 'is-active' : '' }}">
                                    {{ $pText }}
                                </a>
                            @endforeach
                        </div>

                        <!-- B. Filtros avanzados (Cuadrícula responsive de 3 filas × 4 columnas) -->
                        <div class="ml-filter-section-title">
                            <i class="fas fa-sliders-h text-primary"></i> B. Filtros avanzados
                        </div>
                        <form method="GET" action="{{ route('ml.index') }}" id="mlGlobalFilterForm">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
                            <input type="hidden" name="tab" id="mlActiveTabInput" value="{{ $activeTab ?? 'resumen' }}">
                            <input type="hidden" name="period_preset" id="mlPeriodPresetInput" value="{{ $resolvedPeriod['preset'] ?? 'all' }}">

                            <!-- Primera fila: Fecha inicial, Hora inicial, Fecha final, Hora final -->
                            <div class="row">
                                <div class="col-lg-3 col-md-6 col-12">
                                    <div class="ml-field-group">
                                        <label for="mlFilterFechaInicio" class="ml-field-label">Fecha inicial</label>
                                        <input type="date" id="mlFilterFechaInicio" name="fecha_inicio" value="{{ request('fecha_inicio', optional($resolvedPeriod['start'] ?? null)->format('Y-m-d')) }}" class="form-control ml-field-input">
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 col-12">
                                    <div class="ml-field-group">
                                        <label for="mlFilterHoraInicio" class="ml-field-label">Hora inicial</label>
                                        <input type="time" id="mlFilterHoraInicio" name="hora_inicio" value="{{ request('hora_inicio', '00:00') }}" class="form-control ml-field-input">
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 col-12">
                                    <div class="ml-field-group">
                                        <label for="mlFilterFechaFin" class="ml-field-label">Fecha final</label>
                                        <input type="date" id="mlFilterFechaFin" name="fecha_fin" value="{{ request('fecha_fin', optional($resolvedPeriod['end'] ?? null)->format('Y-m-d')) }}" class="form-control ml-field-input">
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 col-12">
                                    <div class="ml-field-group">
                                        <label for="mlFilterHoraFin" class="ml-field-label">Hora final</label>
                                        <input type="time" id="mlFilterHoraFin" name="hora_fin" value="{{ request('hora_fin', '23:59') }}" class="form-control ml-field-input">
                                    </div>
                                </div>
                            </div>

                            <!-- Segunda fila: Fuente de datos, Dataset, Tipo de modelo, Resultado del algoritmo -->
                            <div class="row">
                                <div class="col-lg-3 col-md-6 col-12">
                                    <div class="ml-field-group">
                                        <label for="mlFilterOriginScope" class="ml-field-label">Fuente de datos</label>
                                        <select id="mlFilterOriginScope" name="origin_scope" class="form-control ml-field-input">
                                            <option value="">Todas las fuentes</option>
                                            <option value="porco_sensors" {{ request('origin_scope') === 'porco_sensors' ? 'selected' : '' }}>Sensores Porco Illapa</option>
                                            <option value="kaggle_experimental" {{ request('origin_scope') === 'kaggle_experimental' ? 'selected' : '' }}>Experimental (Kaggle / UCI)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 col-12">
                                    <div class="ml-field-group">
                                        <label for="mlFilterSourceType" class="ml-field-label">Dataset</label>
                                        <select id="mlFilterSourceType" name="source_type" class="form-control ml-field-input">
                                            <option value="">Todos los datasets</option>
                                            @foreach($sourceLabels as $srcKey => $srcText)
                                                <option value="{{ $srcKey }}" {{ request('source_type') === $srcKey ? 'selected' : '' }}>{{ $srcText }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 col-12">
                                    <div class="ml-field-group">
                                        <label for="mlFilterAlgorithm" class="ml-field-label">Tipo de modelo</label>
                                        <select id="mlFilterAlgorithm" name="algorithm" class="form-control ml-field-input">
                                            <option value="">Todos los modelos</option>
                                            <option value="IsolationForest" {{ request('algorithm') === 'IsolationForest' ? 'selected' : '' }}>Isolation Forest</option>
                                            <option value="LocalOutlierFactor" {{ request('algorithm') === 'LocalOutlierFactor' ? 'selected' : '' }}>Local Outlier Factor</option>
                                            <option value="RandomForest" {{ request('algorithm') === 'RandomForest' ? 'selected' : '' }}>Random Forest</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 col-12">
                                    <div class="ml-field-group">
                                        <label for="mlFilterClassification" class="ml-field-label">Resultado del algoritmo</label>
                                        <select id="mlFilterClassification" name="classification" class="form-control ml-field-input">
                                            <option value="">Todos los resultados</option>
                                            <option value="normal" {{ request('classification') === 'normal' ? 'selected' : '' }}>Normales (1)</option>
                                            <option value="anomala" {{ request('classification') === 'anomala' ? 'selected' : '' }}>Anómalas (-1)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- Tercera fila: Área / Galería, Zona / Nivel, Sensor, Búsqueda -->
                            <div class="row">
                                <div class="col-lg-3 col-md-6 col-12">
                                    <div class="ml-field-group">
                                        <label for="mlFilterAreaId" class="ml-field-label">Área / Galería</label>
                                        <select id="mlFilterAreaId" name="area_id" class="form-control ml-field-input">
                                            <option value="">Todas las áreas</option>
                                            @foreach($areas as $area)
                                                <option value="{{ $area->id }}" {{ (string) request('area_id') === (string) $area->id ? 'selected' : '' }}>{{ $area->nombre }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 col-12">
                                    <div class="ml-field-group">
                                        <label for="mlFilterZonaNivel" class="ml-field-label">Zona / Nivel</label>
                                        <select id="mlFilterZonaNivel" name="zona_nivel" class="form-control ml-field-input">
                                            <option value="">Todos los niveles</option>
                                            @foreach($mineLevels as $niv)
                                                <option value="{{ $niv }}" {{ (string) request('zona_nivel') === (string) $niv ? 'selected' : '' }}>Nivel {{ $niv }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 col-12">
                                    <div class="ml-field-group">
                                        <label for="mlFilterSensorId" class="ml-field-label">Sensor</label>
                                        <select id="mlFilterSensorId" name="sensor_id" class="form-control ml-field-input">
                                            <option value="">Todos los sensores</option>
                                            @foreach($allSensors as $sItem)
                                                <option value="{{ $sItem->id }}" {{ (string) request('sensor_id') === (string) $sItem->id ? 'selected' : '' }}>{{ $sItem->device_id }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-lg-3 col-md-6 col-12">
                                    <div class="ml-field-group">
                                        <label for="mlFilterSearchQ" class="ml-field-label">Búsqueda</label>
                                        <input type="text" id="mlFilterSearchQ" name="q" value="{{ request('q') }}" class="form-control ml-field-input" placeholder="Buscar por fuente, área o estado...">
                                    </div>
                                </div>
                            </div>

                            <!-- Barra inferior de estado del período y botones de acción -->
                            <div class="ml-filter-footer">
                                <div class="small text-muted">
                                    <i class="fas fa-calendar-alt text-info mr-1"></i>
                                    Período activo (<code>America/La_Paz</code>):
                                    <strong class="text-white">{{ $resolvedPeriod['label'] ?? 'Todo el histórico' }}</strong>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 10px;">
                                    <button type="submit" class="btn btn-primary btn-sm m-0 px-3" style="height: 36px;">
                                        <i class="fas fa-filter mr-1"></i> Aplicar filtros
                                    </button>
                                    <a href="{{ route('ml.index') }}" class="btn btn-outline-secondary btn-sm m-0 px-3" style="height: 36px; display: inline-flex; align-items: center;">
                                        <i class="fas fa-undo mr-1"></i> Limpiar
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- =========================================================================
                     4. RESUMEN ESTADÍSTICO (10 Indicadores Dinámicos + Distinción)
                     ========================================================================= -->
                @php
                    $statVar = $statisticalSummary['variation'] ?? [];
                    $entDist = $statisticalSummary['entity_distinction'] ?? [];
                @endphp
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-2" style="gap: 8px;">
                        <h6 class="ml-section-heading mb-0">
                            <i class="fas fa-chart-pie text-info mr-1"></i> Resumen Estadístico
                        </h6>
                        <div class="small text-muted">
                            Ejecuciones modelo: <code>{{ $entDist['model_executions'] ?? 0 }}</code> ·
                            Registros analizados: <code>{{ $entDist['analyzed_records'] ?? 0 }}</code> ·
                            Lecturas sensores: <code>{{ $entDist['individual_sensor_readings'] ?? 0 }}</code> ·
                            Incidentes/Alertas: <code>{{ $entDist['registered_incidents_alerts'] ?? 0 }}</code>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-sm-6 col-lg-3 mb-3">
                            <div class="card ml-kpi-card h-100">
                                <div class="card-body py-3 px-3">
                                    <span class="detail-kv-label">Registros Procesados · Ejecuciones</span>
                                    <div class="d-flex align-items-baseline justify-content-between mt-1">
                                        <div class="h3 mb-0 font-weight-bold">{{ $totalCount }}</div>
                                        <span class="badge badge-info">{{ $statisticalSummary['executions_count'] ?? 1 }} ejecuciones</span>
                                    </div>
                                    <small class="text-muted d-block mt-1">Algoritmo principal: Isolation Forest</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-sm-6 col-lg-3 mb-3">
                            <div class="card ml-kpi-card h-100">
                                <div class="card-body py-3 px-3">
                                    <span class="detail-kv-label">Normales (1) · Anómalas (-1)</span>
                                    <div class="d-flex align-items-baseline justify-content-between mt-1">
                                        <div>
                                            <span class="h3 mb-0 font-weight-bold text-success">{{ $normalCount }}</span>
                                            <span class="text-muted mx-1">/</span>
                                            <span class="h3 mb-0 font-weight-bold text-danger">{{ $anomalyCount }}</span>
                                        </div>
                                        <span class="badge badge-{{ $anomalyPercentage >= 10 ? 'danger' : 'warning' }}">{{ number_format($anomalyPercentage, 2) }}%</span>
                                    </div>
                                    <small class="text-muted d-block mt-1">Promedio por intervalo: <strong>{{ $statisticalSummary['avg_anomalies_per_period'] ?? 0 }}</strong> anóm.</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-sm-6 col-lg-3 mb-3">
                            <div class="card ml-kpi-card h-100">
                                <div class="card-body py-3 px-3">
                                    <span class="detail-kv-label">Sensores y Zonas Analizadas</span>
                                    <div class="h4 mb-1 mt-1 font-weight-bold">
                                        {{ $statisticalSummary['sensors_analyzed'] ?? 0 }} sensores · {{ $statisticalSummary['zones_analyzed'] ?? 0 }} zonas
                                    </div>
                                    <small class="text-muted d-block">
                                        En mina: <strong class="text-success">{{ $connectedSensorsCount }} conectados</strong> / {{ $disconnectedSensorsCount }} descon.
                                    </small>
                                </div>
                            </div>
                        </div>

                        <div class="col-sm-6 col-lg-3 mb-3">
                            <div class="card ml-kpi-card h-100">
                                <div class="card-body py-3 px-3">
                                    <span class="detail-kv-label">Última Ejecución y Variación</span>
                                    <div class="h5 mb-1 mt-1 font-weight-bold">
                                        {{ $lastAnalysis ? $lastAnalysis->timezone('America/La_Paz')->format('d/m/Y H:i') : 'Sin ejecuciones' }}
                                    </div>
                                    <small class="{{ ($statVar['direction'] ?? '') === 'aumento' ? 'text-danger' : (($statVar['direction'] ?? '') === 'disminucion' ? 'text-success' : 'text-info') }} font-weight-bold d-block">
                                        {{ $statVar['label'] ?? 'Estable' }}
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- =========================================================================
                     5. NAVEGACIÓN JERÁRQUICA DE SECCIONES ANALÍTICAS
                     ========================================================================= -->
                @php $currentTab = $activeTab ?? 'resumen'; @endphp
                <div class="d-flex flex-wrap mb-4 pb-2" id="mlModuleTabs" role="tablist" style="gap: 8px; border-bottom: 1px solid var(--border);">
                    <button type="button" class="btn btn-sm ml-tab-btn {{ $currentTab === 'resumen' ? 'btn-primary' : 'btn-outline-info' }}" data-ml-tab="resumen">
                        <i class="fas fa-tachometer-alt mr-1"></i> 1. Resumen estadístico <span class="d-none">1. Resumen general</span>
                    </button>
                    <button type="button" class="btn btn-sm ml-tab-btn {{ $currentTab === 'graficos' ? 'btn-primary' : 'btn-outline-info' }}" data-ml-tab="graficos">
                        <i class="fas fa-chart-pie mr-1"></i> 4. Gráficos estadísticos
                    </button>
                    <button type="button" class="btn btn-sm ml-tab-btn {{ $currentTab === 'comparativo' ? 'btn-primary' : 'btn-outline-info' }}" data-ml-tab="comparativo">
                        <i class="fas fa-balance-scale mr-1"></i> 3. Comparativas <span class="d-none">2. Análisis comparativo</span>
                    </button>
                    <button type="button" class="btn btn-sm ml-tab-btn {{ $currentTab === 'fechas' ? 'btn-primary' : 'btn-outline-info' }}" data-ml-tab="fechas">
                        <i class="fas fa-calendar-day mr-1"></i> 2. Análisis por fechas
                    </button>
                    <button type="button" class="btn btn-sm ml-tab-btn {{ in_array($currentTab, ['riesgos', 'temporal']) ? 'btn-primary' : 'btn-outline-info' }}" data-ml-tab="riesgos">
                        <i class="fas fa-chart-line mr-1"></i> 5. Tendencias y predicciones <span class="d-none">3. Análisis temporal 4. Predicción y evaluación de riesgos</span>
                    </button>
                    <button type="button" class="btn btn-sm ml-tab-btn {{ $currentTab === 'historial' ? 'btn-primary' : 'btn-outline-info' }}" data-ml-tab="historial">
                        <i class="fas fa-history mr-1"></i> 6. Historial IA/ML <span class="d-none">5. Historial de análisis</span>
                    </button>
                    <button type="button" class="btn btn-sm ml-tab-btn {{ $currentTab === 'informes' ? 'btn-primary' : 'btn-outline-info' }}" data-ml-tab="informes">
                        <i class="fas fa-file-pdf mr-1"></i> 7. Informes <span class="d-none">6. Informes IA / ML</span>
                    </button>
                    <button type="button" class="btn btn-sm ml-tab-btn {{ $currentTab === 'modelos' ? 'btn-primary' : 'btn-outline-info' }}" data-ml-tab="modelos">
                        <i class="fas fa-project-diagram mr-1"></i> 8. Evaluación de modelos <span class="d-none">7. Modelos y rendimiento</span>
                    </button>
                </div>

                <!-- =========================================================================
                     PESTAÑA 1: RESUMEN ESTADÍSTICO Y EXPLORADOR INTERACTIVO
                     ========================================================================= -->
                <div class="ml-tab-pane {{ $currentTab === 'resumen' ? '' : 'd-none' }}" id="ml-pane-resumen">
                    <div class="row mb-4">
                        <div class="col-lg-6 mb-3">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-play-circle"></i> Ejecutar Análisis vía API Python</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6 mb-3 mb-md-0">
                                            <form action="{{ route('ml.analyze.kaggle') }}" method="POST">
                                                @csrf
                                                <label for="kaggle_source_type" class="form-label">Dataset Experimental (Kaggle / UCI)</label>
                                                <select id="kaggle_source_type" name="source_type" class="form-control form-control-sm mb-2">
                                                    @foreach($experimentalSources as $srcKey)
                                                        <option value="{{ $srcKey }}" {{ request('source_type') === $srcKey ? 'selected' : '' }}>
                                                            {{ $sourceLabels[$srcKey] ?? $srcKey }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <div class="d-flex flex-wrap" style="gap: 6px;">
                                                    <input type="number" id="kaggle_limit" name="limit" value="20" min="1" max="100" class="form-control form-control-sm" style="max-width: 72px;" title="Cantidad de registros a analizar" aria-label="Cantidad de registros experimentales">
                                                    <input type="number" id="kaggle_offset" name="offset" value="0" min="0" max="60000" class="form-control form-control-sm" style="max-width: 82px;" title="Desplazamiento inicial (offset)" aria-label="Desplazamiento inicial">
                                                    <button type="submit" class="btn btn-primary btn-sm flex-fill m-0">
                                                        <i class="fas fa-search"></i> Analizar Experimental
                                                    </button>
                                                </div>
                                                <small class="text-muted d-block mt-1">Selecciona deslizamientos, gases dinámicos o signos vitales (separados de Porco).</small>
                                            </form>
                                        </div>
                                        <div class="col-md-6">
                                            <form action="{{ route('ml.analyze.sensors') }}" method="POST">
                                                @csrf
                                                <label for="sensors_limit" class="form-label">Sensores Porco Illapa (<code>sensor_data</code>)</label>
                                                <div class="d-flex flex-wrap" style="gap: 8px;">
                                                    <select name="sensor_source" class="form-control form-control-sm" style="max-width: 240px;" aria-label="Tipo de sensor Porco Illapa">
                                                        <option value="porco_sensors_gases">Gases + MPU/SW ESP32 (MQ-7 / MQ-135)</option>
                                                        <option value="porco_sensors_structural">Movimiento / Vibración ESP32 (MPU-6050 + SW-1801P)</option>
                                                        <option value="porco_sensors_vitals">Signos Vitales ESP32 (BPM / SpO2)</option>
                                                    </select>
                                                    <input type="number" id="sensors_limit" name="limit" value="20" min="1" max="50" class="form-control form-control-sm" style="max-width: 90px;" aria-label="Cantidad de lecturas de sensores">
                                                    <button type="submit" class="btn btn-info btn-sm flex-fill m-0">
                                                        <i class="fas fa-sensor"></i> Analizar Sensores
                                                    </button>
                                                </div>
                                                <small class="text-muted d-block mt-1">Evalúa lecturas reales y reglas determinísticas del Sistema Experto.</small>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-6 mb-3">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-cogs"></i> Estado del Modelo y Evaluación Experimental</h6>
                                </div>
                                <div class="card-body">
                                    @php $hasAnyMetrics = collect($metricsBySource ?? [])->filter()->isNotEmpty(); @endphp
                                    @if($hasAnyMetrics)
                                        <div class="mb-2" style="max-height: 120px; overflow-y: auto;">
                                            @foreach(($metricsBySource ?? []) as $mKey => $mData)
                                                @if($mData)
                                                    <div class="mb-2 pb-1" style="border-bottom: 1px dashed var(--border);">
                                                        <div class="small font-weight-bold">{{ $sourceLabels[$mKey] ?? $mKey }}</div>
                                                        <div class="small text-muted">
                                                            {{ $mData['dataset'] ?? $mKey }} · {{ number_format($mData['rows_clean'] ?? 0) }} filas · {{ count($mData['features'] ?? []) }} variables
                                                        </div>
                                                        <div class="d-flex flex-wrap mt-1" style="gap: 5px;">
                                                            @foreach(($mData['experiments'] ?? []) as $exp)
                                                                <span class="badge badge-secondary">
                                                                    c={{ $exp['contamination'] }}: {{ $exp['anomaly_count'] }} anóm. ({{ number_format(($exp['anomaly_rate'] ?? 0) * 100, 1) }}%)
                                                                </span>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                @endif
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="small text-muted mb-2">Ejecuta el entrenamiento inicial desde Python o desde el control administrativo.</p>
                                    @endif

                                    @hasrole('administrador-principal')
                                        <form action="{{ route('ml.train') }}" method="POST" class="d-flex flex-wrap align-items-end mt-2" style="gap: 8px;">
                                            @csrf
                                            <div style="min-width: 190px; flex: 1 1 190px;">
                                                <label class="small mb-0" for="train_source_type">Dataset a entrenar</label>
                                                <select id="train_source_type" name="source_type" class="form-control form-control-sm">
                                                    @foreach($experimentalSources as $srcKey)
                                                        <option value="{{ $srcKey }}" {{ request('source_type') === $srcKey ? 'selected' : '' }}>
                                                            {{ $sourceLabels[$srcKey] ?? $srcKey }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="small mb-0">Árboles</label>
                                                <input type="number" name="n_estimators" value="{{ $localMetrics['selected_configuration']['n_estimators'] ?? 200 }}" min="10" max="500" class="form-control form-control-sm" style="width: 78px;">
                                            </div>
                                            <div>
                                                <label class="small mb-0">Contaminación</label>
                                                <input type="number" step="0.005" name="contamination" value="{{ $localMetrics['selected_configuration']['contamination'] ?? 0.02 }}" min="0.005" max="0.25" class="form-control form-control-sm" style="width: 86px;">
                                            </div>
                                            <div>
                                                <label class="small mb-0">Semilla</label>
                                                <input type="number" name="random_state" value="{{ $localMetrics['selected_configuration']['random_state'] ?? 42 }}" min="0" class="form-control form-control-sm" style="width: 72px;">
                                            </div>
                                            <button type="submit" class="btn btn-warning btn-sm m-0">
                                                <i class="fas fa-sync-alt"></i> Reentrenar (Admin)
                                            </button>
                                        </form>
                                    @endhasrole
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Explorador Interactivo Grande de Anomalías -->
                    <div class="row mb-4">
                        <div class="col-12 mb-3">
                            <div class="card">
                                <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
                                    <div>
                                        <h6 class="mb-0">
                                            <i class="fas fa-chart-line"></i> Explorador Interactivo de Anomalías (<code>decision_function</code>)
                                        </h6>
                                        <small class="text-muted">
                                            @if($activeClassification === 'anomala')
                                                Filtro activo: <strong>Anómalas (-1)</strong> — se mantiene la serie contextual para ubicar cada pico anómalo con claridad.
                                            @elseif($activeClassification === 'normal')
                                                Filtro activo: <strong>Normales (1)</strong> — se conserva la serie completa para referencia.
                                            @else
                                                Usa la rueda del ratón, los botones de zoom o los controles de salto para aproximarte a cada anomalía.
                                            @endif
                                        </small>
                                    </div>

                                    <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                        <span id="mlZoomBadge" class="badge badge-info" style="font-size: 0.78rem; padding: 6px 10px;">Zoom: 100%</span>
                                        <span id="mlAnomalyCounter" class="badge badge-danger" style="font-size: 0.78rem; padding: 6px 10px;">0 anomalías en serie</span>
                                        <div class="btn-group btn-group-sm" role="group" aria-label="Controles de aproximación">
                                            <button type="button" id="mlBtnPrevAnomaly" class="btn btn-outline-danger btn-sm m-0" title="Ir a la anomalía anterior y acercar">
                                                <i class="fas fa-step-backward"></i> Anterior
                                            </button>
                                            <button type="button" id="mlBtnNextAnomaly" class="btn btn-outline-danger btn-sm m-0" title="Ir a la siguiente anomalía y acercar">
                                                Siguiente <i class="fas fa-step-forward"></i>
                                            </button>
                                        </div>
                                        <div class="btn-group btn-group-sm" role="group" aria-label="Controles de zoom">
                                            <button type="button" id="mlBtnZoomIn" class="btn btn-outline-info btn-sm m-0" title="Acercar gráfica (+)">
                                                <i class="fas fa-search-plus"></i> Acercar
                                            </button>
                                            <button type="button" id="mlBtnZoomOut" class="btn btn-outline-info btn-sm m-0" title="Alejar gráfica (-)">
                                                <i class="fas fa-search-minus"></i> Alejar
                                            </button>
                                            <button type="button" id="mlBtnResetZoom" class="btn btn-outline-secondary btn-sm m-0" title="Restablecer vista completa">
                                                <i class="fas fa-compress-arrows-alt"></i> Restablecer
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div class="card-body">
                                    @if(count($chartPoints) >= 1)
                                        <div id="mlChartWrapper" style="position: relative; width: 100%; border: 1px solid var(--border); border-radius: 10px; overflow: hidden; background: color-mix(in srgb, var(--bg-card, #0f172a) 92%, transparent);">
                                            <svg id="mlInteractiveSvg" viewBox="0 0 1060 390" class="w-100 d-block" style="height: 390px; cursor: grab; user-select: none;" role="img" aria-label="Explorador interactivo de puntuaciones de anomalía"></svg>
                                            <div id="mlChartTooltip" style="display: none; position: absolute; z-index: 20; pointer-events: none; min-width: 240px; max-width: 320px; padding: 10px 12px; border-radius: 8px; background: rgba(15, 23, 42, 0.95); color: #f8fafc; border: 1px solid rgba(56, 189, 248, 0.45); box-shadow: 0 8px 24px rgba(0,0,0,0.35); font-size: 0.78rem; line-height: 1.4;"></div>
                                        </div>

                                        <div class="d-flex align-items-center justify-content-between flex-wrap mt-2" style="gap: 12px;">
                                            <div class="d-flex align-items-center flex-fill" style="gap: 10px; min-width: 220px;">
                                                <label for="mlChartPan" class="small text-muted mb-0 text-nowrap">Desplazar ventana:</label>
                                                <input type="range" id="mlChartPan" min="0" max="1000" value="0" class="custom-range flex-fill" disabled>
                                            </div>
                                            <div id="mlSelectedPointInfo" class="small text-muted">
                                                Línea roja punteada = umbral relativo <code>0.00</code> · Puntos rojos con aro = anomalías (<code>-1</code>) · Haz clic en un punto para inspeccionar.
                                            </div>
                                        </div>
                                    @else
                                        <p class="text-muted mb-0">Ejecuta un análisis experimental o de sensores para visualizar el explorador de anomalías.</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    @php
                        $sortOptions = [
                            'analyzed_at' => 'Fecha análisis',
                            'anomaly_score' => 'Puntuación de anomalía',
                            'classification' => 'Clasificación ML',
                            'origin_scope' => 'Fuente',
                            'area' => 'Área',
                            'id' => 'ID',
                        ];
                    @endphp

                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
                        <h6 class="font-weight-bold mb-0"><i class="fas fa-table mr-1"></i> Tabla de Observaciones Analizadas</h6>
                        <div class="d-flex" style="gap: 6px;">
                            <a href="{{ route('ml.reports.export', array_merge(request()->query(), ['report_type' => '1', 'format' => 'pdf'])) }}" class="btn btn-outline-danger btn-sm py-1 px-2 m-0">
                                <i class="fas fa-file-pdf"></i> Exportar PDF Filtrado
                            </a>
                            <a href="{{ route('ml.reports.export', array_merge(request()->query(), ['report_type' => '1', 'format' => 'excel'])) }}" class="btn btn-outline-success btn-sm py-1 px-2 m-0">
                                <i class="fas fa-file-excel"></i> Exportar Excel Filtrado
                            </a>
                        </div>
                    </div>

                    <x-table-toolbar
                        :paginator="$analyses"
                        :sort-options="$sortOptions"
                        :current-sort="$sort['key']"
                        :current-dir="$sort['dir']"
                        default-sort="analyzed_at"
                        default-dir="desc"
                        label="análisis"
                    />

                    <div class="table-responsive">
                        <table class="table table-hover table-actions-last">
                            <thead>
                                <tr>
                                    <x-sortable-th column="id" label="ID" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                    <x-sortable-th column="analyzed_at" label="Fecha y Hora" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                    <x-sortable-th column="origin_scope" label="Fuente / Dataset" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                    <x-sortable-th column="area" label="Área / Ámbito" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                    <x-sortable-th column="algorithm" label="Modelo" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                    <x-sortable-th column="classification" label="Resultado ML" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                    <x-sortable-th column="anomaly_score" label="Puntuación" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                    <x-sortable-th column="expert_status" label="Sistema Experto" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                    <th>Variables Atípicas</th>
                                    <th class="text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($analyses as $row)
                                    <tr>
                                        <td>#{{ $row->id }}</td>
                                        <td>{{ optional($row->analyzed_at)->timezone('America/La_Paz')->format('d/m/Y H:i') }}</td>
                                        <td>
                                            <span class="badge badge-{{ $row->origin_scope === 'porco_sensors' ? 'info' : 'secondary' }}">
                                                {{ $sourceLabels[$row->source_type] ?? ($row->origin_scope === 'porco_sensors' ? 'Sensores Porco' : 'Experimental Kaggle/UCI') }}
                                            </span>
                                        </td>
                                        <td>{{ $row->area->nombre ?? 'Externa / Global' }}</td>
                                        <td><small>{{ $row->algorithm ?: 'IsolationForest' }}</small></td>
                                        <td>
                                            <span class="badge badge-{{ $row->ml_prediction === -1 ? 'danger' : 'success' }}">
                                                {{ $row->ml_prediction === -1 ? 'Anómala (-1)' : 'Normal (1)' }}
                                            </span>
                                        </td>
                                        <td><code>{{ number_format($row->anomaly_score, 4) }}</code></td>
                                        <td>
                                            <span class="badge badge-{{ $row->attention_level === 'critico' ? 'danger' : ($row->attention_level === 'alto' ? 'warning' : 'secondary') }}">
                                                {{ $row->expert_status ?? 'NO_EVALUADO' }}
                                            </span>
                                        </td>
                                        <td>
                                            @if(!empty($row->contributing_variables))
                                                {{ implode(', ', $row->contributing_variables) }}
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            <a href="{{ route('ml.show', $row) }}" class="btn btn-outline-info btn-sm btn-worker-action" title="Ver detalle completo del análisis" aria-label="Ver detalle del análisis {{ $row->id }}">
                                                <i class="fas fa-eye" aria-hidden="true"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-center py-4 text-muted">
                                            No existen registros de análisis para el período o filtros seleccionados.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <x-table-pagination :paginator="$analyses" label="análisis" />
                </div>

                <!-- =========================================================================
                     PESTAÑA 2: ANÁLISIS POR FECHAS (Agrupación por Hora, Día, Semana, Mes)
                     ========================================================================= -->
                <div class="ml-tab-pane {{ $currentTab === 'fechas' ? '' : 'd-none' }}" id="ml-pane-fechas">
                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                            <h6 class="mb-0"><i class="fas fa-calendar-alt"></i> Desglose Estadístico por Intervalos de Fecha y Hora (<code>America/La_Paz</code>)</h6>
                            <form method="GET" action="{{ route('ml.index') }}" class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                                <input type="hidden" name="tab" value="fechas">
                                <select name="temp_granularity" class="form-control form-control-sm" style="width: 170px;">
                                    <option value="hora" {{ ($temporalAndRisk['granularity'] ?? '') === 'hora' ? 'selected' : '' }}>Agrupación por Hora</option>
                                    <option value="diario" {{ ($temporalAndRisk['granularity'] ?? 'diario') === 'diario' ? 'selected' : '' }}>Agrupación Diaria</option>
                                    <option value="semanal" {{ ($temporalAndRisk['granularity'] ?? '') === 'semanal' ? 'selected' : '' }}>Agrupación Semanal</option>
                                    <option value="mensual" {{ ($temporalAndRisk['granularity'] ?? '') === 'mensual' ? 'selected' : '' }}>Agrupación Mensual</option>
                                </select>
                                <input type="date" name="fecha_inicio" value="{{ request('fecha_inicio') }}" class="form-control form-control-sm" style="width: 140px;">
                                <input type="date" name="fecha_fin" value="{{ request('fecha_fin') }}" class="form-control form-control-sm" style="width: 140px;">
                                <button type="submit" class="btn btn-primary btn-sm m-0">Actualizar</button>
                            </form>
                        </div>
                        <div class="card-body">
                            @php $timeline = $temporalAndRisk['timeline'] ?? []; @endphp
                            @if(!empty($timeline))
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover">
                                        <thead>
                                            <tr>
                                                <th>Intervalo ({{ ucfirst($temporalAndRisk['granularity'] ?? 'diario') }})</th>
                                                <th>Total Registros</th>
                                                <th>Normales (1)</th>
                                                <th>Anómalas (-1)</th>
                                                <th>% Anomalías</th>
                                                <th>Prom. Temperatura</th>
                                                <th>Prom. Gases</th>
                                                <th>Prom. Humedad/Prec.</th>
                                                <th>Prom. Vibración</th>
                                                <th>Índice de Riesgo</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($timeline as $tb)
                                                <tr>
                                                    <td><strong>{{ $tb['period'] }}</strong></td>
                                                    <td>{{ $tb['total'] }}</td>
                                                    <td class="text-success">{{ $tb['normals'] }}</td>
                                                    <td class="text-danger font-weight-bold">{{ $tb['anomalies'] }}</td>
                                                    <td>{{ $tb['anomaly_rate_pct'] }}%</td>
                                                    <td>{{ $tb['temp_avg'] ?? '—' }}</td>
                                                    <td>{{ $tb['gas_avg'] ?? '—' }}</td>
                                                    <td>{{ $tb['hum_avg'] ?? '—' }}</td>
                                                    <td>{{ $tb['vib_avg'] ?? '—' }}</td>
                                                    <td>
                                                        <span class="badge badge-{{ $tb['risk_level'] === 'CRITICO' ? 'danger' : ($tb['risk_level'] === 'ALTO' ? 'warning' : 'info') }}">
                                                            {{ $tb['risk_index'] }} / 100 ({{ $tb['risk_level'] }})
                                                        </span>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <p class="text-muted mb-0">No hay registros en el período seleccionado.</p>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- =========================================================================
                     PESTAÑA 3: COMPARATIVAS ENTRE PERÍODOS Y SENSORES (Sección 4)
                     ========================================================================= -->
                <div class="ml-tab-pane {{ $currentTab === 'comparativo' ? '' : 'd-none' }}" id="ml-pane-comparativo">
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-balance-scale"></i> COMPARATIVAS ENTRE PERÍODOS, SENSORES, ZONAS Y VARIABLES</h6>
                        </div>
                        <div class="card-body">
                            <form method="GET" action="{{ route('ml.index') }}" class="mb-3">
                                <input type="hidden" name="tab" value="comparativo">
                                <div class="row" style="row-gap: 10px;">
                                    <div class="col-md-3">
                                        <label class="small mb-1 font-weight-bold">Modo de comparación temporal</label>
                                        <select name="comp_preset" class="form-control form-control-sm">
                                            @foreach($comparisonPresets as $cpKey => $cpLabel)
                                                <option value="{{ $cpKey }}" {{ ($comparativeData['comp_preset'] ?? 'mitades_automaticas') === $cpKey ? 'selected' : '' }}>
                                                    {{ $cpLabel }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="small mb-1">Variable de medición</label>
                                        <select name="comp_variable" class="form-control form-control-sm">
                                            @foreach($comparableVariables as $vKey => $vCfg)
                                                <option value="{{ $vKey }}" {{ ($comparativeData['selected_variable'] ?? 'co') === $vKey ? 'selected' : '' }}>
                                                    {{ $vCfg['label'] }} ({{ $vCfg['unit'] }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="small mb-1">Tipo de sensor</label>
                                        <select name="comp_tipo_sensor" class="form-control form-control-sm">
                                            <option value="">Todos los tipos</option>
                                            <option value="gases_toxicos" {{ request('comp_tipo_sensor') === 'gases_toxicos' ? 'selected' : '' }}>Gases Tóxicos</option>
                                            <option value="movimiento_tierra" {{ request('comp_tipo_sensor') === 'movimiento_tierra' ? 'selected' : '' }}>Movimiento de Tierra</option>
                                            <option value="signos_vitales" {{ request('comp_tipo_sensor') === 'signos_vitales' ? 'selected' : '' }}>Signos Vitales</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="small mb-1">Nivel de la mina</label>
                                        <select name="comp_nivel" class="form-control form-control-sm">
                                            <option value="">Todos los niveles</option>
                                            @foreach($mineLevels as $niv)
                                                <option value="{{ $niv }}" {{ (string) request('comp_nivel') === (string) $niv ? 'selected' : '' }}>Nivel {{ $niv }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="small mb-1">Galería / Zona</label>
                                        <select name="comp_area_id" class="form-control form-control-sm">
                                            <option value="">Todas las galerías</option>
                                            @foreach($areas as $area)
                                                <option value="{{ $area->id }}" {{ (string) request('comp_area_id') === (string) $area->id ? 'selected' : '' }}>{{ $area->nombre }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="row mt-2 align-items-end" style="row-gap: 10px;">
                                    <div class="col-md-2">
                                        <label class="small mb-1">Período A (Inicio)</label>
                                        <input type="date" name="comp_start_a" value="{{ request('comp_start_a') }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="small mb-1">Período A (Fin)</label>
                                        <input type="date" name="comp_end_a" value="{{ request('comp_end_a') }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="small mb-1">Período B (Inicio)</label>
                                        <input type="date" name="comp_start_b" value="{{ request('comp_start_b') }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="small mb-1">Período B (Fin)</label>
                                        <input type="date" name="comp_end_b" value="{{ request('comp_end_b') }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-4 d-flex" style="gap: 8px;">
                                        <button type="submit" class="btn btn-primary btn-sm flex-fill m-0">
                                            <i class="fas fa-sync-alt"></i> Ejecutar Comparativa
                                        </button>
                                        <a href="{{ route('ml.index', ['tab' => 'comparativo']) }}" class="btn btn-secondary btn-sm m-0">
                                            Restablecer
                                        </a>
                                    </div>
                                </div>
                            </form>

                            @php
                                $vSum = $comparativeData['variable_summary'] ?? [];
                                $pComp = $comparativeData['period_comparison'] ?? [];
                                $pA = $pComp['period_a'] ?? [];
                                $pB = $pComp['period_b'] ?? [];
                            @endphp

                            <!-- Tabla Comparativa Completa Período A vs Período B (Cantidad y Proporción) -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-exchange-alt"></i> Tabla Comparativa entre Períodos (Cantidad Absoluta y Proporción Relativa)</h6>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Período</th>
                                                    <th>Total de Registros</th>
                                                    <th>Registros Normales (1)</th>
                                                    <th>Registros Anómalos (-1)</th>
                                                    <th>Porcentaje de Anomalías</th>
                                                    <th>Promedio ({{ $vSum['label'] ?? 'Variable' }})</th>
                                                    <th>Valor Máximo</th>
                                                    <th>Valor Mínimo</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td><strong>{{ $pComp['label_a'] ?? 'Período A' }}</strong></td>
                                                    <td>{{ $pA['total'] ?? 0 }}</td>
                                                    <td class="text-success">{{ $pA['normals'] ?? 0 }}</td>
                                                    <td class="text-danger font-weight-bold">{{ $pA['anomalies'] ?? 0 }}</td>
                                                    <td><strong>{{ $pA['anomaly_rate'] ?? 0 }}%</strong></td>
                                                    <td>{{ $pA['var_avg'] ?? '—' }}</td>
                                                    <td>{{ $pA['var_max'] ?? '—' }}</td>
                                                    <td>{{ $pA['var_min'] ?? '—' }}</td>
                                                </tr>
                                                <tr>
                                                    <td><strong>{{ $pComp['label_b'] ?? 'Período B' }}</strong></td>
                                                    <td>{{ $pB['total'] ?? 0 }}</td>
                                                    <td class="text-success">{{ $pB['normals'] ?? 0 }}</td>
                                                    <td class="text-danger font-weight-bold">{{ $pB['anomalies'] ?? 0 }}</td>
                                                    <td><strong>{{ $pB['anomaly_rate'] ?? 0 }}%</strong></td>
                                                    <td>{{ $pB['var_avg'] ?? '—' }}</td>
                                                    <td>{{ $pB['var_max'] ?? '—' }}</td>
                                                    <td>{{ $pB['var_min'] ?? '—' }}</td>
                                                </tr>
                                                <tr style="background: rgba(139, 92, 246, 0.12);">
                                                    <td><strong>Variación (B frente a A)</strong></td>
                                                    <td>{{ ($pB['total'] ?? 0) - ($pA['total'] ?? 0) >= 0 ? '+' : '' }}{{ ($pB['total'] ?? 0) - ($pA['total'] ?? 0) }} reg.</td>
                                                    <td>{{ ($pB['normals'] ?? 0) - ($pA['normals'] ?? 0) >= 0 ? '+' : '' }}{{ ($pB['normals'] ?? 0) - ($pA['normals'] ?? 0) }}</td>
                                                    <td>
                                                        <span class="badge badge-{{ ($pComp['anomaly_count_diff'] ?? 0) > 0 ? 'danger' : 'success' }}">
                                                            {{ ($pComp['anomaly_count_diff'] ?? 0) >= 0 ? '+' : '' }}{{ $pComp['anomaly_count_diff'] ?? 0 }} ({{ ($pComp['anomaly_count_diff_pct'] ?? 0) >= 0 ? '+' : '' }}{{ $pComp['anomaly_count_diff_pct'] ?? 0 }}%)
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-{{ ($pComp['anomaly_rate_diff_pts'] ?? 0) > 0 ? 'danger' : 'success' }}">
                                                            {{ ($pComp['anomaly_rate_diff_pts'] ?? 0) >= 0 ? '+' : '' }}{{ $pComp['anomaly_rate_diff_pts'] ?? 0 }} pts ({{ ($pComp['anomaly_rate_diff_pct'] ?? 0) >= 0 ? '+' : '' }}{{ $pComp['anomaly_rate_diff_pct'] ?? 0 }}% en proporción)
                                                        </span>
                                                    </td>
                                                    <td colspan="3">
                                                        Variación promedio variable:
                                                        <strong>{{ ($pComp['variable_avg_diff_pct'] ?? 0) >= 0 ? '+' : '' }}{{ $pComp['variable_avg_diff_pct'] ?? 0 }}%</strong>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <!-- Tabla comparativa por sensores -->
                            <h6 class="font-weight-bold mb-2"><i class="fas fa-microchip"></i> Comparación de Sensores Instalados Frente a Valores de Referencia</h6>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <th>Sensor</th>
                                            <th>Tipo</th>
                                            <th>Nivel</th>
                                            <th>Galería</th>
                                            <th>Lecturas</th>
                                            <th>Mín / Prom / Máx</th>
                                            <th>Umbral Referencia</th>
                                            <th>Comparación Visual</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse(($comparativeData['sensor_comparisons'] ?? []) as $sc)
                                            @php
                                                $barPct = ($sc['max'] !== null && $sc['ref_max'] > 0) ? min(100, round(($sc['max'] / $sc['ref_max']) * 100)) : 8;
                                            @endphp
                                            <tr>
                                                <td><strong>{{ $sc['device_id'] }}</strong></td>
                                                <td>{{ $sc['tipo'] }}</td>
                                                <td>Nivel {{ $sc['nivel'] }}</td>
                                                <td>{{ $sc['galeria'] }}</td>
                                                <td>{{ $sc['readings_count'] }}</td>
                                                <td>
                                                    @if($sc['has_real_readings'])
                                                        <code>{{ $sc['min'] }} / {{ $sc['avg'] }} / {{ $sc['max'] }}</code>
                                                    @else
                                                        <span class="text-muted small">Sin lecturas en BD</span>
                                                    @endif
                                                </td>
                                                <td><code>&le; {{ $sc['ref_max'] }}</code></td>
                                                <td style="min-width: 140px;">
                                                    <div style="height: 8px; border-radius: 5px; background: rgba(148,163,184,0.2); overflow: hidden;">
                                                        <div style="width: {{ $barPct }}%; height: 100%; background: {{ $sc['exceeds_ref'] ? '#ef4444' : '#22c55e' }};"></div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="8" class="text-center text-muted">No hay sensores que coincidan con el filtro comparativo.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- =========================================================================
                     PESTAÑA 4: VISUALIZACIÓN ESTADÍSTICA (Sección 3 — Los 7 Gráficos)
                     ========================================================================= -->
                <div class="ml-tab-pane {{ $currentTab === 'graficos' ? '' : 'd-none' }}" id="ml-pane-graficos">
                    <div class="mb-2">
                        <h6 class="font-weight-bold mb-1">
                            <i class="fas fa-chart-area text-info mr-1"></i> VISUALIZACIÓN ESTADÍSTICA INTERACTIVA (7 GRÁFICOS ANALÍTICOS)
                        </h6>
                        <small class="text-muted">Todos los gráficos responden dinámicamente a los filtros seleccionados y disponen de tooltips contextuales.</small>
                    </div>

                    <div class="row">
                        <!-- GRÁFICO 1: Análisis de anomalías por fecha (Líneas: Anomalías, Normales y Total) -->
                        <div class="col-lg-8 mb-3">
                            <div class="card h-100">
                                <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                                    <h6 class="mb-0"><i class="fas fa-chart-line text-info mr-1"></i> Gráfico 1. Análisis de Anomalías por Fecha (Total, Normales y Anómalas)</h6>
                                    <span class="badge badge-secondary">Agrupación: {{ ucfirst($temporalAndRisk['granularity'] ?? 'diario') }}</span>
                                </div>
                                <div class="card-body">
                                    @php $g1Data = $statisticalCharts['chart1_timeline'] ?? []; @endphp
                                    @if(count($g1Data) >= 1)
                                        @php
                                            $gw = 680; $gh = 210; $gpX = 40; $gpY = 22;
                                            $gMax = max(1, collect($g1Data)->max('total'));
                                            $gCount = count($g1Data);
                                            $ptsTotal = []; $ptsNorm = []; $ptsAnom = [];
                                            foreach ($g1Data as $gi => $gb) {
                                                $gx = $gpX + ($gi / max($gCount - 1, 1)) * ($gw - 2 * $gpX);
                                                $gyT = $gpY + (1 - ($gb['total'] / $gMax)) * ($gh - 2 * $gpY);
                                                $gyN = $gpY + (1 - ($gb['normals'] / $gMax)) * ($gh - 2 * $gpY);
                                                $gyA = $gpY + (1 - ($gb['anomalies'] / $gMax)) * ($gh - 2 * $gpY);
                                                $ptsTotal[] = ['x' => round($gx, 1), 'y' => round($gyT, 1), 'v' => $gb['total'], 'p' => $gb['period']];
                                                $ptsNorm[] = ['x' => round($gx, 1), 'y' => round($gyN, 1), 'v' => $gb['normals'], 'p' => $gb['period']];
                                                $ptsAnom[] = ['x' => round($gx, 1), 'y' => round($gyA, 1), 'v' => $gb['anomalies'], 'p' => $gb['period']];
                                            }
                                        @endphp
                                        <svg viewBox="0 0 {{ $gw }} {{ $gh }}" class="w-100" style="max-height: 220px;">
                                            <polyline fill="none" stroke="#38bdf8" stroke-width="2" stroke-dasharray="4 2" points="{{ implode(' ', array_map(fn($p) => "{$p['x']},{$p['y']}", $ptsTotal)) }}" />
                                            <polyline fill="none" stroke="#22c55e" stroke-width="2.2" points="{{ implode(' ', array_map(fn($p) => "{$p['x']},{$p['y']}", $ptsNorm)) }}" />
                                            <polyline fill="none" stroke="#ef4444" stroke-width="2.6" points="{{ implode(' ', array_map(fn($p) => "{$p['x']},{$p['y']}", $ptsAnom)) }}" />
                                            @foreach($ptsAnom as $idx => $pa)
                                                <circle cx="{{ $pa['x'] }}" cy="{{ $pa['y'] }}" r="4.5" fill="#ef4444">
                                                    <title>{{ $pa['p'] }} · Total: {{ $ptsTotal[$idx]['v'] }} | Normales: {{ $ptsNorm[$idx]['v'] }} | Anómalas: {{ $pa['v'] }}</title>
                                                </circle>
                                                <circle cx="{{ $ptsNorm[$idx]['x'] }}" cy="{{ $ptsNorm[$idx]['y'] }}" r="3.5" fill="#22c55e">
                                                    <title>{{ $pa['p'] }} · Normales: {{ $ptsNorm[$idx]['v'] }}</title>
                                                </circle>
                                                <text x="{{ $pa['x'] }}" y="{{ $gh - 4 }}" text-anchor="middle" fill="#94a3b8" font-size="9">{{ $pa['p'] }}</text>
                                            @endforeach
                                        </svg>
                                        <div class="d-flex justify-content-center small mt-1" style="gap: 16px;">
                                            <span><strong style="color:#38bdf8;">---</strong> Total registros</span>
                                            <span><strong style="color:#22c55e;">&bull;</strong> Observaciones normales (1)</span>
                                            <span><strong style="color:#ef4444;">&bull;</strong> Anomalías detectadas (-1)</span>
                                        </div>
                                    @else
                                        <p class="small text-muted mb-0">Sin datos para graficar serie por fecha.</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- GRÁFICO 2: Distribución de resultados (Dona circular SVG con cantidades y porcentajes) -->
                        <div class="col-lg-4 mb-3">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-chart-pie text-success mr-1"></i> Gráfico 2. Distribución de Resultados</h6>
                                </div>
                                <div class="card-body d-flex flex-column align-items-center justify-content-center">
                                    @php
                                        $g2 = $statisticalCharts['chart2_distribution'] ?? ['normals' => 0, 'anomalies' => 0, 'normal_pct' => 0, 'anomaly_pct' => 0];
                                        $circ = 2 * M_PI * 54;
                                        $anomArc = ($g2['anomaly_pct'] / 100) * $circ;
                                        $normArc = $circ - $anomArc;
                                    @endphp
                                    <svg viewBox="0 0 150 150" style="width: 150px; height: 150px;">
                                        <circle cx="75" cy="75" r="54" fill="none" stroke="#22c55e" stroke-width="18"
                                                stroke-dasharray="{{ round($normArc, 2) }} {{ round($circ, 2) }}" transform="rotate(-90 75 75)">
                                            <title>Normales (1): {{ $g2['normals'] }} ({{ $g2['normal_pct'] }}%)</title>
                                        </circle>
                                        <circle cx="75" cy="75" r="54" fill="none" stroke="#ef4444" stroke-width="18"
                                                stroke-dasharray="{{ round($anomArc, 2) }} {{ round($circ, 2) }}"
                                                stroke-dashoffset="-{{ round($normArc, 2) }}" transform="rotate(-90 75 75)">
                                            <title>Anómalas (-1): {{ $g2['anomalies'] }} ({{ $g2['anomaly_pct'] }}%)</title>
                                        </circle>
                                        <text x="75" y="72" text-anchor="middle" fill="var(--text, #f8fafc)" font-size="14" font-weight="bold">{{ $totalCount }}</text>
                                        <text x="75" y="88" text-anchor="middle" fill="#94a3b8" font-size="9">Total</text>
                                    </svg>
                                    <div class="w-100 mt-2 small">
                                        <div class="d-flex justify-content-between">
                                            <span><strong class="text-success">&bull; Normales (1):</strong></span>
                                            <strong>{{ $g2['normals'] }} ({{ $g2['normal_pct'] }}%)</strong>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span><strong class="text-danger">&bull; Anómalos (-1):</strong></span>
                                            <strong>{{ $g2['anomalies'] }} ({{ $g2['anomaly_pct'] }}%)</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- GRÁFICO 3: Anomalías por zona -->
                        <div class="col-lg-6 mb-3">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-map-marked-alt text-warning mr-1"></i> Gráfico 3. Anomalías por Zona / Fuente</h6>
                                </div>
                                <div class="card-body">
                                    @php
                                        $g3Zones = $statisticalCharts['chart3_by_zone'] ?? [];
                                        $maxZAnom = max(1, collect($g3Zones)->max('anomalies'));
                                    @endphp
                                    @forelse($g3Zones as $zRow)
                                        @php $zPct = round(($zRow['anomalies'] / $maxZAnom) * 100); @endphp
                                        <div class="mb-2" title="{{ $zRow['label'] }}: {{ $zRow['anomalies'] }} anómalas de {{ $zRow['total'] }} ({{ $zRow['rate_pct'] }}%)">
                                            <div class="d-flex justify-content-between small">
                                                <span>{{ $zRow['label'] }}</span>
                                                <strong>{{ $zRow['anomalies'] }} anóm. / {{ $zRow['total'] }} ({{ $zRow['rate_pct'] }}%)</strong>
                                            </div>
                                            <div style="height: 10px; border-radius: 6px; background: rgba(148,163,184,0.2); overflow: hidden;">
                                                <div style="width: {{ max(4, $zPct) }}%; height: 100%; background: linear-gradient(90deg, #f59e0b, #ef4444);"></div>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="small text-muted mb-0">Sin zonas registradas.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <!-- GRÁFICO 4: Anomalías y lecturas por sensor -->
                        <div class="col-lg-6 mb-3">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-microchip text-info mr-1"></i> Gráfico 4. Comportamiento y Anomalías por Sensor</h6>
                                </div>
                                <div class="card-body">
                                    @php $g4Sensors = array_slice($statisticalCharts['chart4_by_sensor'] ?? [], 0, 7); @endphp
                                    @forelse($g4Sensors as $sBar)
                                        @php
                                            $sPct = ($sBar['max'] !== null && $sBar['ref_max'] > 0) ? min(100, round(($sBar['max'] / $sBar['ref_max']) * 100)) : 12;
                                        @endphp
                                        <div class="mb-2" title="{{ $sBar['device_id'] }} ({{ $sBar['galeria'] }}): Máx={{ $sBar['max'] ?? 'S/D' }} vs Ref={{ $sBar['ref_max'] }}">
                                            <div class="d-flex justify-content-between small">
                                                <span><strong>{{ $sBar['device_id'] }}</strong> <small class="text-muted">({{ $sBar['galeria'] }})</small></span>
                                                <span>Máx: <code>{{ $sBar['max'] ?? '—' }}</code> / Ref: <code>{{ $sBar['ref_max'] }}</code></span>
                                            </div>
                                            <div style="height: 9px; border-radius: 5px; background: rgba(148,163,184,0.2); overflow: hidden;">
                                                <div style="width: {{ $sPct }}%; height: 100%; background: {{ $sBar['exceeds_ref'] ? '#ef4444' : '#38bdf8' }};"></div>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="small text-muted mb-0">Sin sensores registrados.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>

                        <!-- GRÁFICO 5: Evolución de variables ambientales (solo variables que realmente existan en los registros) -->
                        <div class="col-lg-12 mb-3">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-thermometer-half text-primary mr-1"></i> Gráfico 5. Evolución de Variables Ambientales y Operativas (Variables Realmente Presentes en los Registros)</h6>
                                </div>
                                <div class="card-body">
                                    @php $g5Vars = $statisticalCharts['chart5_existing_variables'] ?? []; @endphp
                                    @if(!empty($g5Vars))
                                        <div class="row">
                                            @foreach($g5Vars as $vKey => $vInfo)
                                                <div class="col-md-6 col-lg-4 mb-3">
                                                    <div class="p-2 rounded h-100" style="border: 1px solid var(--border);">
                                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                                            <strong class="small text-info">{{ $vInfo['label'] }}</strong>
                                                            <span class="badge badge-secondary">{{ $vInfo['count'] }} lecturas</span>
                                                        </div>
                                                        <div class="small text-muted mb-1">
                                                            Mín: <code>{{ $vInfo['min'] }}</code> · Prom: <code>{{ $vInfo['avg'] }}</code> · Máx: <code>{{ $vInfo['max'] }} {{ $vInfo['unit'] }}</code>
                                                        </div>
                                                        @php
                                                            $pts = $vInfo['points'] ?? [];
                                                            $vw = 280; $vh = 75; $vp = 8;
                                                            $vVals = array_column($pts, 'val');
                                                            $vMin = !empty($vVals) ? min($vVals) : 0;
                                                            $vMax = !empty($vVals) ? max(max($vVals), $vMin + 0.1) : 1;
                                                            $vPoly = [];
                                                            foreach ($pts as $pi => $ptItem) {
                                                                $px = $vp + ($pi / max(count($pts) - 1, 1)) * ($vw - 2 * $vp);
                                                                $py = $vp + (1 - (($ptItem['val'] - $vMin) / max($vMax - $vMin, 0.1))) * ($vh - 2 * $vp);
                                                                $vPoly[] = round($px, 1) . ',' . round($py, 1);
                                                            }
                                                        @endphp
                                                        @if(count($vPoly) >= 2)
                                                            <svg viewBox="0 0 {{ $vw }} {{ $vh }}" class="w-100" style="height: 75px;">
                                                                <polyline fill="none" stroke="#a855f7" stroke-width="2" points="{{ implode(' ', $vPoly) }}" />
                                                            </svg>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @else
                                        <p class="small text-muted mb-0">No se encontraron variables numéricas específicas en el subconjunto filtrado actual.</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- GRÁFICO 6: Comparación visual de períodos -->
                        <div class="col-lg-6 mb-3">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-columns text-info mr-1"></i> Gráfico 6. Comparación Visual entre Dos Períodos</h6>
                                </div>
                                <div class="card-body">
                                    @php
                                        $g6 = $statisticalCharts['chart6_period_comparison'] ?? [];
                                        $g6A = $g6['period_a'] ?? ['total' => 0, 'normals' => 0, 'anomalies' => 0, 'anomaly_rate' => 0];
                                        $g6B = $g6['period_b'] ?? ['total' => 0, 'normals' => 0, 'anomalies' => 0, 'anomaly_rate' => 0];
                                        $g6Max = max(1, $g6A['total'] ?? 0, $g6B['total'] ?? 0);
                                    @endphp
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between small mb-1">
                                            <strong>{{ $g6['label_a'] ?? 'Período A' }}</strong>
                                            <span>Total: {{ $g6A['total'] }} | Anómalas: <strong class="text-danger">{{ $g6A['anomalies'] }} ({{ $g6A['anomaly_rate'] }}%)</strong></span>
                                        </div>
                                        <div style="height: 12px; border-radius: 6px; background: rgba(148,163,184,0.2); overflow: hidden; display: flex;">
                                            <div style="width: {{ round((($g6A['normals'] ?? 0) / $g6Max) * 100) }}%; background: #22c55e;" title="Normales A: {{ $g6A['normals'] }}"></div>
                                            <div style="width: {{ round((($g6A['anomalies'] ?? 0) / $g6Max) * 100) }}%; background: #ef4444;" title="Anómalas A: {{ $g6A['anomalies'] }}"></div>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="d-flex justify-content-between small mb-1">
                                            <strong>{{ $g6['label_b'] ?? 'Período B' }}</strong>
                                            <span>Total: {{ $g6B['total'] }} | Anómalas: <strong class="text-danger">{{ $g6B['anomalies'] }} ({{ $g6B['anomaly_rate'] }}%)</strong></span>
                                        </div>
                                        <div style="height: 12px; border-radius: 6px; background: rgba(148,163,184,0.2); overflow: hidden; display: flex;">
                                            <div style="width: {{ round((($g6B['normals'] ?? 0) / $g6Max) * 100) }}%; background: #22c55e;" title="Normales B: {{ $g6B['normals'] }}"></div>
                                            <div style="width: {{ round((($g6B['anomalies'] ?? 0) / $g6Max) * 100) }}%; background: #ef4444;" title="Anómalas B: {{ $g6B['anomalies'] }}"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- GRÁFICO 7: Distribución temporal (Períodos con mayor frecuencia de anomalías) -->
                        <div class="col-lg-6 mb-3">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-calendar-times text-danger mr-1"></i> Gráfico 7. Distribución Temporal de Mayor Frecuencia de Anomalías</h6>
                                </div>
                                <div class="card-body">
                                    @php
                                        $g7Peaks = $statisticalCharts['chart7_peak_distribution'] ?? [];
                                        $g7Max = max(1, collect($g7Peaks)->max('anomalies'));
                                    @endphp
                                    @forelse($g7Peaks as $pkRow)
                                        <div class="mb-2" title="Período {{ $pkRow['period'] }}: {{ $pkRow['anomalies'] }} anomalías · Índice de riesgo {{ $pkRow['risk_index'] }}/100">
                                            <div class="d-flex justify-content-between small">
                                                <span><strong>{{ $pkRow['period'] }}</strong> ({{ $pkRow['risk_level'] }})</span>
                                                <span class="text-danger font-weight-bold">{{ $pkRow['anomalies'] }} anomalías ({{ $pkRow['anomaly_rate_pct'] }}%)</span>
                                            </div>
                                            <div style="height: 9px; border-radius: 5px; background: rgba(148,163,184,0.2); overflow: hidden;">
                                                <div style="width: {{ max(5, round(($pkRow['anomalies'] / $g7Max) * 100)) }}%; height: 100%; background: #ef4444;"></div>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="small text-muted mb-0">Sin períodos críticos registrados.</p>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- =========================================================================
                     PESTAÑA 5: TENDENCIAS Y PREDICCIONES (Sección 5)
                     ========================================================================= -->
                <div class="ml-tab-pane {{ in_array($currentTab, ['riesgos', 'temporal']) ? '' : 'd-none' }}" id="ml-pane-riesgos">
                    @php $prob = $temporalAndRisk['probabilistic_estimation'] ?? []; @endphp
                    <div class="row mb-3">
                        <div class="col-lg-4 mb-3">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-sitemap text-info"></i> 1. Clasificación de Anomalías (Isolation Forest)</h6>
                                </div>
                                <div class="card-body">
                                    <p class="small text-muted">
                                        Identifica observaciones atípicas (<code>-1</code>) y normales (<code>1</code>) por aislamiento recursivo no supervisado.
                                    </p>
                                    <div class="detail-kv-list">
                                        <div class="detail-kv-item">
                                            <span class="detail-kv-label">Anomalías en el Período</span>
                                            <span class="detail-kv-value text-danger font-weight-bold">{{ $anomalyCount }} de {{ $totalCount }} ({{ $anomalyPercentage }}%)</span>
                                        </div>
                                        <div class="detail-kv-item">
                                            <span class="detail-kv-label">Tendencia Reciente</span>
                                            <span class="detail-kv-value">{{ $anomalyTrend['label'] ?? 'Estable' }}</span>
                                        </div>
                                        <div class="detail-kv-item">
                                            <span class="detail-kv-label">Criterio Metodológico</span>
                                            <span class="detail-kv-value"><code>decision_function</code> mide atipicidad estadística relativa, nunca probabilidad directa de accidente.</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 mb-3">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-tachometer-alt text-warning"></i> 2. Índice de Riesgo por Reglas y Umbrales</h6>
                                </div>
                                <div class="card-body">
                                    <p class="small text-muted">
                                        Calculado combinando la frecuencia de anomalías, intensidad del desvío y reglas del Sistema Experto.
                                    </p>
                                    <div class="h2 font-weight-bold mb-1 {{ ($temporalAndRisk['overall_risk_index'] ?? 0) >= 50 ? 'text-danger' : 'text-warning' }}">
                                        {{ $temporalAndRisk['overall_risk_index'] ?? 0 }} / 100
                                    </div>
                                    <span class="badge badge-{{ ($temporalAndRisk['overall_risk_level'] ?? 'BAJO') === 'CRITICO' ? 'danger' : 'warning' }} mb-2">
                                        Nivel: {{ $temporalAndRisk['overall_risk_level'] ?? 'BAJO' }}
                                    </span>
                                    <div class="small text-muted">
                                        Períodos críticos detectados:
                                        @forelse(array_slice($temporalAndRisk['peak_periods'] ?? [], 0, 4) as $pk)
                                            <div>• <strong>{{ $pk['period'] }}</strong>: {{ $pk['anomalies'] }} anómalas (Índice {{ $pk['risk_index'] }}/100)</div>
                                        @empty
                                            <div>Sin picos críticos registrados.</div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-4 mb-3">
                            <div class="card h-100">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-percentage text-success"></i> 3. Probabilidad Estimada (Modelo Calibrado)</h6>
                                </div>
                                <div class="card-body">
                                    @if(!empty($prob['available']))
                                        <div class="detail-kv-list mb-2">
                                            <div class="detail-kv-item">
                                                <span class="detail-kv-label">Fecha de Estimación</span>
                                                <span class="detail-kv-value">{{ $prob['estimated_at'] }}</span>
                                            </div>
                                            <div class="detail-kv-item">
                                                <span class="detail-kv-label">Horizonte de Predicción</span>
                                                <span class="detail-kv-value">{{ $prob['horizon'] }}</span>
                                            </div>
                                            <div class="detail-kv-item">
                                                <span class="detail-kv-label">Probabilidad Media Estimada</span>
                                                <span class="detail-kv-value h5 text-warning mb-0">{{ $prob['mean_probability_pct'] }}%</span>
                                            </div>
                                            <div class="detail-kv-item">
                                                <span class="detail-kv-label">Confianza (Validación Holdout 25%)</span>
                                                <span class="detail-kv-value">{{ $prob['model_name'] }} · F1={{ $prob['f1_score'] }} · Prec={{ $prob['precision'] }}</span>
                                            </div>
                                        </div>
                                        @if(!empty($prob['top_features']))
                                            <div class="small font-weight-bold">Variables influyentes:</div>
                                            <div class="d-flex flex-wrap mt-1" style="gap: 5px;">
                                                @foreach($prob['top_features'] as $tf)
                                                    <span class="badge badge-info">{{ $tf['feature'] }} ({{ round($tf['importance'] * 100, 1) }}%)</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    @else
                                        <div class="alert alert-warning small mb-2">
                                            <strong>Rigor Metodológico (Sin probabilidades inventadas):</strong><br>
                                            {{ $prob['limitation_note'] ?? 'Datos insuficientes para probabilidad supervisada.' }}
                                        </div>
                                        <small class="text-muted d-block">
                                            Selecciona <strong>Signos Vitales Trabajador</strong> o <strong>Gases Dinámicos MOX</strong> en el filtro superior para consultar probabilidades supervisadas calibradas con etiquetas de referencia.
                                        </small>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- =========================================================================
                     PESTAÑA 6: HISTORIAL IA / ML (Sección 6)
                     ========================================================================= -->
                <div class="ml-tab-pane {{ $currentTab === 'historial' ? '' : 'd-none' }}" id="ml-pane-historial">
                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                            <h6 class="mb-0"><i class="fas fa-history"></i> Bitácora Histórica de Ejecuciones de Modelos y Comparador de Corridas</h6>
                            <form method="GET" action="{{ route('ml.index') }}" class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                <input type="hidden" name="tab" value="historial">
                                <input type="text" name="run_code" value="{{ request('run_code') }}" class="form-control form-control-sm" placeholder="ID ejecución (ej. RUN-...)" style="width: 170px;">
                                <select name="run_status" class="form-control form-control-sm" style="width: 140px;">
                                    <option value="">Todo estado</option>
                                    <option value="COMPLETADO" {{ request('run_status') === 'COMPLETADO' ? 'selected' : '' }}>COMPLETADO</option>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm m-0">Filtrar Corridas</button>
                            </form>
                        </div>
                        <div class="card-body">
                            @php
                                $runs = $executionHistory['runs'] ?? collect();
                                $runComp = $executionHistory['comparison'] ?? null;
                            @endphp

                            @if($runs->count() >= 2)
                                <form method="GET" action="{{ route('ml.index') }}" class="mb-3 p-3 rounded" style="border: 1px solid var(--border);">
                                    <input type="hidden" name="tab" value="historial">
                                    <div class="row align-items-end" style="row-gap: 8px;">
                                        <div class="col-md-5">
                                            <label class="small mb-1">Ejecución Base (A)</label>
                                            <select name="compare_run_a" class="form-control form-control-sm">
                                                @foreach($runs as $rItem)
                                                    <option value="{{ $rItem->id }}" {{ optional($runComp['run_a'] ?? null)->id === $rItem->id ? 'selected' : '' }}>
                                                        {{ $rItem->run_code }} · {{ optional($rItem->executed_at)->timezone('America/La_Paz')->format('d/m/Y H:i') }} ({{ $sourceLabels[$rItem->source_type] ?? $rItem->source_type }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="small mb-1">Ejecución a Comparar (B)</label>
                                            <select name="compare_run_b" class="form-control form-control-sm">
                                                @foreach($runs as $rItem)
                                                    <option value="{{ $rItem->id }}" {{ optional($runComp['run_b'] ?? null)->id === $rItem->id ? 'selected' : '' }}>
                                                        {{ $rItem->run_code }} · {{ optional($rItem->executed_at)->timezone('America/La_Paz')->format('d/m/Y H:i') }} ({{ $sourceLabels[$rItem->source_type] ?? $rItem->source_type }})
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <button type="submit" class="btn btn-primary btn-sm btn-block m-0">Comparar</button>
                                        </div>
                                    </div>

                                    @if($runComp)
                                        <div class="row mt-3">
                                            <div class="col-md-4">
                                                <small class="text-muted d-block">Cambio en registros procesados:</small>
                                                <strong>{{ $runComp['run_a']->total_records }} &rarr; {{ $runComp['run_b']->total_records }} ({{ $runComp['diff_records'] >= 0 ? '+' : '' }}{{ $runComp['diff_records'] }})</strong>
                                            </div>
                                            <div class="col-md-4">
                                                <small class="text-muted d-block">Cambio en anomalías detectadas:</small>
                                                <strong class="text-danger">{{ $runComp['run_a']->anomaly_count }} &rarr; {{ $runComp['run_b']->anomaly_count }} ({{ $runComp['diff_anomalies'] >= 0 ? '+' : '' }}{{ $runComp['diff_anomalies'] }})</strong>
                                            </div>
                                            <div class="col-md-4">
                                                <small class="text-muted d-block">Variación en proporción de anomalías:</small>
                                                <strong>{{ $runComp['diff_rate_pct'] >= 0 ? '+' : '' }}{{ $runComp['diff_rate_pct'] }}%</strong>
                                            </div>
                                        </div>
                                    @endif
                                </form>
                            @endif

                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID Ejecución</th>
                                            <th>Fecha y Hora</th>
                                            <th>Fuente / Dataset</th>
                                            <th>Área / Ámbito</th>
                                            <th>Modelo Utilizado</th>
                                            <th>Total Registros</th>
                                            <th>Normales (1)</th>
                                            <th>Anómalas (-1)</th>
                                            <th>% Anom.</th>
                                            <th>Parámetros</th>
                                            <th>Estado</th>
                                            <th class="text-right">Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($runs as $run)
                                            <tr>
                                                <td><code>{{ $run->run_code }}</code></td>
                                                <td>{{ optional($run->executed_at)->timezone('America/La_Paz')->format('d/m/Y H:i:s') }}</td>
                                                <td>{{ $sourceLabels[$run->source_type] ?? $run->source_type }}</td>
                                                <td>{{ $run->area->nombre ?? ($run->origin_scope === 'porco_sensors' ? 'Mina Porco' : 'Experimental') }}</td>
                                                <td>
                                                    <span class="badge badge-{{ $run->run_type === 'training' ? 'warning' : 'info' }}">
                                                        {{ $run->algorithm }}
                                                    </span>
                                                </td>
                                                <td><strong>{{ $run->total_records }}</strong></td>
                                                <td class="text-success">{{ $run->normal_count }}</td>
                                                <td class="text-danger font-weight-bold">{{ $run->anomaly_count }}</td>
                                                <td><code>{{ round($run->anomaly_rate * 100, 1) }}%</code></td>
                                                <td><code class="small">{{ json_encode($run->parameters ?? []) }}</code></td>
                                                <td><span class="badge badge-success">{{ $run->status }}</span></td>
                                                <td class="text-right">
                                                    <a href="{{ route('ml.reports.export', ['report_type' => '1', 'format' => 'pdf', 'source_type' => $run->source_type]) }}" class="btn btn-outline-danger btn-sm py-1 px-2" title="Exportar PDF">
                                                        <i class="fas fa-file-pdf"></i>
                                                    </a>
                                                    <a href="{{ route('ml.reports.export', ['report_type' => '1', 'format' => 'excel', 'source_type' => $run->source_type]) }}" class="btn btn-outline-success btn-sm py-1 px-2" title="Exportar Excel">
                                                        <i class="fas fa-file-excel"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="12" class="text-center text-muted">Aún no se han registrado ejecuciones en el historial.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- =========================================================================
                     PESTAÑA 7: GENERACIÓN DE INFORMES TÉCNICOS (Sección 7 — 10 Tipos)
                     ========================================================================= -->
                <div class="ml-tab-pane {{ $currentTab === 'informes' ? '' : 'd-none' }}" id="ml-pane-informes">
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-file-export"></i> GENERACIÓN DE INFORMES TÉCNICOS EN PDF Y EXCEL (10 TIPOS DE INFORMES)</h6>
                        </div>
                        <div class="card-body">
                            <form method="GET" action="{{ route('ml.reports.export') }}" class="mb-4 p-3 rounded" style="border: 1px solid var(--border);">
                                <div class="row" style="row-gap: 12px;">
                                    <div class="col-md-4">
                                        <label class="small mb-1 font-weight-bold">Tipo de Informe Técnico (1 – 10)</label>
                                        <select name="report_type" class="form-control form-control-sm">
                                            @foreach(['1','2','3','4','5','6','7','8','9','10'] as $rNum)
                                                <option value="{{ $rNum }}">{{ $reportTypes[$rNum] }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="small mb-1 font-weight-bold">Formato</label>
                                        <select name="format" class="form-control form-control-sm">
                                            <option value="pdf">Documento PDF (.pdf)</option>
                                            <option value="excel">Excel (.xls)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="small mb-1">Ámbito de Datos</label>
                                        <select name="origin_scope" class="form-control form-control-sm">
                                            <option value="">Todos (Diferenciados en el informe)</option>
                                            <option value="porco_sensors">Solo Sensores Reales Porco Illapa</option>
                                            <option value="kaggle_experimental">Solo Datasets Experimentales (Kaggle/UCI)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="small mb-1">Dataset / Fuente Específica</label>
                                        <select name="source_type" class="form-control form-control-sm">
                                            <option value="">Todas las fuentes</option>
                                            @foreach($sourceLabels as $sKey => $sText)
                                                <option value="{{ $sKey }}">{{ $sText }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="small mb-1">Galería / Área Minera</label>
                                        <select name="area_id" class="form-control form-control-sm">
                                            <option value="">Todas las áreas</option>
                                            @foreach($areas as $area)
                                                <option value="{{ $area->id }}">{{ $area->nombre }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="small mb-1">Fecha Inicial</label>
                                        <input type="date" name="fecha_inicio" value="{{ request('fecha_inicio') }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="small mb-1">Fecha Final</label>
                                        <input type="date" name="fecha_fin" value="{{ request('fecha_fin') }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-3 d-flex align-items-end">
                                        <button type="submit" class="btn btn-primary btn-sm btn-block m-0">
                                            <i class="fas fa-download mr-1"></i> Generar y Descargar Informe
                                        </button>
                                    </div>
                                </div>
                            </form>

                            <div class="row">
                                @foreach(['1','2','3','4','5','6','7','8','9','10'] as $rCode)
                                    <div class="col-md-6 col-lg-3 mb-3">
                                        <div class="card h-100">
                                            <div class="card-body d-flex flex-column justify-content-between py-3">
                                                <div>
                                                    <span class="badge badge-info mb-1">Informe #{{ $rCode }}</span>
                                                    <h6 class="font-weight-bold mb-2">{{ $reportTypes[$rCode] }}</h6>
                                                    <p class="small text-muted mb-2">
                                                        Incluye portada del proyecto, período, objetivo, metodología, resultados normales y anómalos, tablas, conclusiones y recomendaciones.
                                                    </p>
                                                </div>
                                                <div class="d-flex" style="gap: 6px;">
                                                    <a href="{{ route('ml.reports.export', array_merge(request()->query(), ['report_type' => $rCode, 'format' => 'pdf'])) }}" class="btn btn-outline-danger btn-sm flex-fill m-0">
                                                        <i class="fas fa-file-pdf"></i> PDF
                                                    </a>
                                                    <a href="{{ route('ml.reports.export', array_merge(request()->query(), ['report_type' => $rCode, 'format' => 'excel'])) }}" class="btn btn-outline-success btn-sm flex-fill m-0">
                                                        <i class="fas fa-file-excel"></i> Excel
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <!-- =========================================================================
                     PESTAÑA 8: EVALUACIÓN DE MODELOS DE MACHINE LEARNING (Sección 8)
                     ========================================================================= -->
                <div class="ml-tab-pane {{ $currentTab === 'modelos' ? '' : 'd-none' }}" id="ml-pane-modelos">
                    <div class="card mb-3">
                        <div class="card-header">
                            <h6 class="mb-0"><i class="fas fa-project-diagram"></i> EVALUACIÓN DE MODELOS DE MACHINE LEARNING Y SENSIBILIDAD A CONTAMINACIÓN</h6>
                        </div>
                        <div class="card-body">
                            <!-- Sensibilidad a diferentes valores de contaminación (c=0.01, 0.02, 0.05) -->
                            <h6 class="font-weight-bold mb-2"><i class="fas fa-sliders-h text-warning mr-1"></i> Sensibilidad de Isolation Forest a Diferentes Tasas de Contaminación</h6>
                            <div class="row mb-4">
                                @foreach(($metricsBySource ?? []) as $mKey => $mData)
                                    @if($mData)
                                        <div class="col-md-4 mb-3">
                                            <div class="card h-100">
                                                <div class="card-body py-2 px-3">
                                                    <strong class="text-info d-block">{{ $sourceLabels[$mKey] ?? $mKey }}</strong>
                                                    <small class="text-muted d-block mb-2">
                                                        Muestras: {{ number_format($mData['rows_clean'] ?? 0) }} ·
                                                        Parámetros: <code>n_estimators={{ $mData['selected_configuration']['n_estimators'] ?? 200 }}</code>,
                                                        <code>c={{ $mData['selected_configuration']['contamination'] ?? 0.02 }}</code>
                                                    </small>
                                                    <table class="table table-sm mb-0">
                                                        <thead>
                                                            <tr>
                                                                <th>Contam.</th>
                                                                <th>Normales</th>
                                                                <th>Anómalas</th>
                                                                <th>Score Mín/Med</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach(($mData['experiments'] ?? []) as $exp)
                                                                <tr>
                                                                    <td><code>{{ $exp['contamination'] }}</code></td>
                                                                    <td class="text-success">{{ $exp['normal_count'] }}</td>
                                                                    <td class="text-danger font-weight-bold">{{ $exp['anomaly_count'] }} ({{ round(($exp['anomaly_rate'] ?? 0) * 100, 1) }}%)</td>
                                                                    <td><code>{{ $exp['score_min'] }} / {{ $exp['score_median'] }}</code></td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>

                            <!-- Catálogo y Evaluación Modular Supervisada / No Supervisada -->
                            @foreach(($modularBenchmarks['benchmarks_by_source'] ?? []) as $srcKey => $bData)
                                <div class="mb-4 pb-2" style="border-bottom: 1px solid var(--border);">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap mb-2">
                                        <h6 class="font-weight-bold mb-0">
                                            <i class="fas fa-database text-primary mr-1"></i> {{ $sourceLabels[$srcKey] ?? $srcKey }}
                                            <small class="text-muted ml-2">({{ $bData['rows_evaluated'] ?? 0 }} observaciones evaluadas)</small>
                                        </h6>
                                        @if(!empty($bData['has_reference_labels']))
                                            <span class="badge badge-success">Etiquetas de referencia válidas disponibles</span>
                                        @else
                                            <span class="badge badge-secondary">Evaluación no supervisada (sin etiquetas supervisadas)</span>
                                        @endif
                                    </div>
                                    @if(!empty($bData['reference_label_description']))
                                        <div class="small text-muted mb-2">
                                            <strong>Referencia empleada:</strong> {{ $bData['reference_label_description'] }}
                                        </div>
                                    @endif

                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Modelo</th>
                                                    <th>Familia</th>
                                                    <th>Tiempo Ejecución</th>
                                                    <th>Anomalías Detectadas</th>
                                                    <th>Precision</th>
                                                    <th>Recall</th>
                                                    <th>F1-Score</th>
                                                    <th>Accuracy</th>
                                                    <th>Matriz de Confusión (TN / FP / FN / TP)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach(($bData['models'] ?? []) as $mRow)
                                                    <tr>
                                                        <td><strong>{{ $mRow['model_name'] }}</strong></td>
                                                        <td>{{ $mRow['family'] }}</td>
                                                        <td><code>{{ $mRow['execution_time_ms'] }} ms</code></td>
                                                        <td>
                                                            @if($mRow['anomaly_count'] !== null)
                                                                {{ $mRow['anomaly_count'] }} ({{ round(($mRow['anomaly_rate'] ?? 0) * 100, 1) }}%)
                                                            @else
                                                                <span class="text-muted">N/A</span>
                                                            @endif
                                                        </td>
                                                        @if(!empty($mRow['supervised_metrics_available']))
                                                            <td><code>{{ number_format($mRow['precision'], 4) }}</code></td>
                                                            <td><code>{{ number_format($mRow['recall'], 4) }}</code></td>
                                                            <td><strong class="text-success"><code>{{ number_format($mRow['f1_score'], 4) }}</code></strong></td>
                                                            <td><code>{{ number_format($mRow['accuracy'], 4) }}</code></td>
                                                            <td>
                                                                @php $cm = $mRow['confusion_matrix'] ?? []; @endphp
                                                                <code>TN:{{ $cm['tn'] ?? 0 }} | FP:{{ $cm['fp'] ?? 0 }} | FN:{{ $cm['fn'] ?? 0 }} | TP:{{ $cm['tp'] ?? 0 }}</code>
                                                            </td>
                                                        @else
                                                            <td colspan="5" class="small text-muted">
                                                                {{ $mRow['supervised_note'] ?? 'Sin etiquetas supervisadas para esta fuente.' }}
                                                            </td>
                                                        @endif
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // 1. Control de Pestañas del Módulo IA / ML (8 secciones)
    const tabButtons = document.querySelectorAll('[data-ml-tab]');
    const tabPanes = document.querySelectorAll('.ml-tab-pane');
    const activeTabInput = document.getElementById('mlActiveTabInput');
    const periodPresetInput = document.getElementById('mlPeriodPresetInput');

    ['mlFilterFechaInicio', 'mlFilterHoraInicio', 'mlFilterFechaFin', 'mlFilterHoraFin'].forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', () => {
                if (periodPresetInput) periodPresetInput.value = 'personalizado';
            });
        }
    });

    tabButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.getAttribute('data-ml-tab');
            if (activeTabInput) activeTabInput.value = target;
            tabButtons.forEach(b => {
                const active = b.getAttribute('data-ml-tab') === target;
                b.classList.toggle('btn-primary', active);
                b.classList.toggle('btn-outline-info', !active);
            });
            tabPanes.forEach(p => {
                p.classList.toggle('d-none', p.id !== `ml-pane-${target}`);
            });
            try {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', target);
                window.history.replaceState({}, '', url.toString());
            } catch (_) {}
        });
    });

    // 2. Explorador Interactivo Grande de Anomalías (SVG)
    const svg = document.getElementById('mlInteractiveSvg');
    if (!svg) return;

    const points = @json($chartPoints ?? []);
    const activeClassification = @json($activeClassification);
    const totalPoints = points.length;
    if (totalPoints === 0) return;

    const W = 1060;
    const H = 390;
    const padL = 56;
    const padR = 26;
    const padT = 24;
    const padB = 34;
    const plotW = W - padL - padR;
    const plotH = H - padT - padB;

    const anomalyIndices = [];
    points.forEach((p, idx) => {
        if (Number(p.pred) === -1) anomalyIndices.push(idx);
    });

    let zoom = 1;
    let panStart = 0;
    let focusedAnomalyPos = -1;
    let selectedIdx = null;
    let isDragging = false;
    let dragStartX = 0;
    let dragStartPan = 0;

    const tooltip = document.getElementById('mlChartTooltip');
    const zoomBadge = document.getElementById('mlZoomBadge');
    const anomalyCounter = document.getElementById('mlAnomalyCounter');
    const panInput = document.getElementById('mlChartPan');
    const selectedInfo = document.getElementById('mlSelectedPointInfo');
    const btnIn = document.getElementById('mlBtnZoomIn');
    const btnOut = document.getElementById('mlBtnZoomOut');
    const btnReset = document.getElementById('mlBtnResetZoom');
    const btnPrev = document.getElementById('mlBtnPrevAnomaly');
    const btnNext = document.getElementById('mlBtnNextAnomaly');

    const scores = points.map(p => Number(p.score));
    const minScore = Math.min(Math.min(...scores) - 0.03, -0.16);
    const maxScore = Math.max(Math.max(...scores) + 0.03, 0.22);
    const scoreSpan = Math.max(maxScore - minScore, 0.02);

    function yForScore(val) {
        return padT + (1 - (val - minScore) / scoreSpan) * plotH;
    }

    function maxZoom() {
        return Math.max(4, Math.min(32, totalPoints / 4));
    }

    function visibleSpan() {
        if (totalPoints <= 1) return 1;
        return Math.max(2, (totalPoints - 1) / zoom);
    }

    function clampPan() {
        const span = visibleSpan();
        const maxPan = Math.max(0, (totalPoints - 1) - span);
        panStart = Math.max(0, Math.min(maxPan, panStart));
        if (panInput) {
            panInput.disabled = maxPan <= 0.0001;
            panInput.value = maxPan > 0 ? Math.round((panStart / maxPan) * 1000) : 0;
        }
    }

    function svgEl(tag, attrs = {}, text = null) {
        const el = document.createElementNS('http://www.w3.org/2000/svg', tag);
        for (const [k, v] of Object.entries(attrs)) {
            el.setAttribute(k, String(v));
        }
        if (text !== null) el.textContent = text;
        return el;
    }

    function updateBadges() {
        if (zoomBadge) zoomBadge.textContent = `Zoom: ${Math.round(zoom * 100)}%`;
        if (anomalyCounter) {
            if (anomalyIndices.length === 0) {
                anomalyCounter.textContent = '0 anomalías en serie';
                anomalyCounter.className = 'badge badge-secondary';
            } else if (focusedAnomalyPos >= 0) {
                anomalyCounter.textContent = `Anomalía ${focusedAnomalyPos + 1} de ${anomalyIndices.length}`;
                anomalyCounter.className = 'badge badge-danger';
            } else {
                anomalyCounter.textContent = `${anomalyIndices.length} anomalías en serie`;
                anomalyCounter.className = 'badge badge-danger';
            }
        }
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function renderSelectedInfo(pt) {
        if (!selectedInfo || !pt) return;
        const vars = (pt.variables && pt.variables.length) ? pt.variables.join(', ') : 'Sin desviaciones destacadas';
        const statusText = pt.pred === -1 ? 'Anómala (-1)' : 'Normal (1)';
        selectedInfo.innerHTML =
            `<strong>#${pt.id}</strong> · ${escapeHtml(pt.analyzed_at)} · ` +
            `<span class="${pt.pred === -1 ? 'text-danger font-weight-bold' : 'text-success font-weight-bold'}">${statusText}</span> ` +
            `(score <code>${Number(pt.score).toFixed(4)}</code>) · Variables: <code>${escapeHtml(vars)}</code> ` +
            `<a href="${escapeHtml(pt.url)}" class="ml-2 font-weight-bold text-info">Ver detalle completo &rarr;</a>`;
    }

    function showTooltip(pt, clientX, clientY) {
        if (!tooltip) return;
        const wrap = document.getElementById('mlChartWrapper').getBoundingClientRect();
        const vars = (pt.variables && pt.variables.length) ? pt.variables.join(', ') : 'Ninguna';
        tooltip.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-1">
                <strong>Análisis #${pt.id}</strong>
                <span class="badge badge-${pt.pred === -1 ? 'danger' : 'success'}">${pt.pred === -1 ? 'Anómala (-1)' : 'Normal (1)'}</span>
            </div>
            <div><strong>Fuente:</strong> ${escapeHtml(pt.source_label)}</div>
            <div><strong>Fecha:</strong> ${escapeHtml(pt.analyzed_at)}</div>
            <div><strong>Área:</strong> ${escapeHtml(pt.area)}</div>
            <div><strong>Score:</strong> <code>${Number(pt.score).toFixed(5)}</code></div>
            <div><strong>Variables:</strong> ${escapeHtml(vars)}</div>
            <div class="mt-1 text-info" style="font-size:0.72rem;">Clic para fijar y abrir detalle</div>
        `;
        tooltip.style.display = 'block';
        const tx = Math.min(wrap.width - 260, Math.max(12, clientX - wrap.left + 14));
        const ty = Math.min(wrap.height - 150, Math.max(10, clientY - wrap.top - 24));
        tooltip.style.left = `${tx}px`;
        tooltip.style.top = `${ty}px`;
    }

    function hideTooltip() {
        if (tooltip) tooltip.style.display = 'none';
    }

    function render() {
        clampPan();
        updateBadges();
        while (svg.firstChild) svg.removeChild(svg.firstChild);

        const span = visibleSpan();
        const panEnd = panStart + span;
        const xForIndex = (idx) => {
            if (totalPoints === 1) return padL + plotW / 2;
            return padL + ((idx - panStart) / span) * plotW;
        };

        const gridSteps = 5;
        for (let g = 0; g <= gridSteps; g++) {
            const val = minScore + (g / gridSteps) * scoreSpan;
            const y = yForScore(val);
            svg.appendChild(svgEl('line', {
                x1: padL, y1: y, x2: W - padR, y2: y,
                stroke: 'rgba(148, 163, 184, 0.22)', 'stroke-width': 1
            }));
            svg.appendChild(svgEl('text', {
                x: padL - 8, y: y + 4, 'text-anchor': 'end',
                fill: 'var(--text-secondary, #94a3b8)', 'font-size': 11
            }, val.toFixed(2)));
        }

        const zeroY = yForScore(0.0);
        if (zeroY < H - padB) {
            svg.appendChild(svgEl('rect', {
                x: padL, y: Math.max(padT, zeroY),
                width: plotW, height: Math.max(0, (H - padB) - Math.max(padT, zeroY)),
                fill: 'rgba(239, 68, 68, 0.08)'
            }));
        }

        svg.appendChild(svgEl('line', {
            x1: padL, y1: zeroY, x2: W - padR, y2: zeroY,
            stroke: '#ef4444', 'stroke-dasharray': '6 4', 'stroke-width': 1.6, opacity: 0.9
        }));
        svg.appendChild(svgEl('text', {
            x: W - padR - 4, y: zeroY - 6, 'text-anchor': 'end',
            fill: '#ef4444', 'font-size': 11, 'font-weight': '600'
        }, 'Umbral relativo 0.00'));

        svg.appendChild(svgEl('line', {
            x1: padL, y1: H - padB, x2: W - padR, y2: H - padB,
            stroke: 'rgba(148, 163, 184, 0.45)', 'stroke-width': 1
        }));

        const startIdx = Math.max(0, Math.floor(panStart) - 1);
        const endIdx = Math.min(totalPoints - 1, Math.ceil(panEnd) + 1);

        const defs = svgEl('defs');
        const clip = svgEl('clipPath', { id: 'mlPlotClip' });
        clip.appendChild(svgEl('rect', { x: padL - 2, y: padT - 4, width: plotW + 4, height: plotH + 8 }));
        defs.appendChild(clip);
        svg.appendChild(defs);

        const plotGroup = svgEl('g', { 'clip-path': 'url(#mlPlotClip)' });

        const polyPts = [];
        for (let i = startIdx; i <= endIdx; i++) {
            polyPts.push(`${xForIndex(i).toFixed(1)},${yForScore(points[i].score).toFixed(1)}`);
        }
        if (polyPts.length >= 2) {
            plotGroup.appendChild(svgEl('polyline', {
                fill: 'none',
                stroke: activeClassification === 'anomala' ? 'rgba(34, 211, 238, 0.45)' : 'var(--cian, #22D3EE)',
                'stroke-width': activeClassification === 'anomala' ? 1.8 : 2.3,
                points: polyPts.join(' ')
            }));
        }

        for (let i = startIdx; i <= endIdx; i++) {
            const pt = points[i];
            if (Number(pt.pred) === -1) {
                const cx = xForIndex(i);
                const cy = yForScore(pt.score);
                plotGroup.appendChild(svgEl('line', {
                    x1: cx, y1: padT, x2: cx, y2: H - padB,
                    stroke: 'rgba(239, 68, 68, 0.25)', 'stroke-dasharray': '3 3', 'stroke-width': 1.2
                }));
                plotGroup.appendChild(svgEl('circle', {
                    cx, cy, r: selectedIdx === i ? 12 : 9,
                    fill: 'rgba(239, 68, 68, 0.16)',
                    stroke: '#ef4444', 'stroke-width': selectedIdx === i ? 2.2 : 1.3
                }));
            }
        }

        for (let i = startIdx; i <= endIdx; i++) {
            const pt = points[i];
            const isAnom = Number(pt.pred) === -1;
            const cx = xForIndex(i);
            const cy = yForScore(pt.score);
            const dimmed = (activeClassification === 'anomala' && !isAnom) || (activeClassification === 'normal' && isAnom);
            const radius = isAnom ? (selectedIdx === i ? 7 : 5.8) : (selectedIdx === i ? 5.5 : 3.8);

            const circle = svgEl('circle', {
                cx, cy, r: radius,
                fill: isAnom ? '#ef4444' : '#22c55e',
                stroke: selectedIdx === i ? '#ffffff' : 'rgba(15,23,42,0.7)',
                'stroke-width': selectedIdx === i ? 2 : 1,
                opacity: dimmed ? 0.25 : 0.96,
                style: 'cursor: pointer;'
            });

            circle.addEventListener('mouseenter', (ev) => showTooltip(pt, ev.clientX, ev.clientY));
            circle.addEventListener('mousemove', (ev) => showTooltip(pt, ev.clientX, ev.clientY));
            circle.addEventListener('mouseleave', hideTooltip);
            circle.addEventListener('click', () => {
                selectedIdx = i;
                renderSelectedInfo(pt);
                render();
            });
            plotGroup.appendChild(circle);

            if (isAnom && (zoom >= 2.2 || anomalyIndices.length <= 12)) {
                plotGroup.appendChild(svgEl('text', {
                    x: cx, y: Math.max(padT + 12, cy - 12),
                    'text-anchor': 'middle',
                    fill: '#fca5a5', 'font-size': 10, 'font-weight': '700'
                }, `#${pt.id}`));
            }
        }

        svg.appendChild(plotGroup);

        const labelSlots = Math.min(5, Math.max(2, Math.floor(span) + 1));
        for (let s = 0; s < labelSlots; s++) {
            const idx = Math.min(totalPoints - 1, Math.max(0, Math.round(panStart + (s / Math.max(1, labelSlots - 1)) * span)));
            const x = xForIndex(idx);
            const p = points[idx];
            if (!p) continue;
            svg.appendChild(svgEl('text', {
                x, y: H - 12, 'text-anchor': 'middle',
                fill: 'var(--text-secondary, #94a3b8)', 'font-size': 10
            }, `#${p.id} (${p.analyzed_at.split(' ')[0]})`));
        }
    }

    function zoomAt(factor, anchorRatio = 0.5) {
        const oldSpan = visibleSpan();
        const anchorIdx = panStart + anchorRatio * oldSpan;
        zoom = Math.max(1, Math.min(maxZoom(), zoom * factor));
        const newSpan = visibleSpan();
        panStart = anchorIdx - anchorRatio * newSpan;
        render();
    }

    function focusIndex(idx) {
        if (idx < 0 || idx >= totalPoints) return;
        selectedIdx = idx;
        zoom = Math.max(zoom, Math.min(maxZoom(), Math.max(3.5, totalPoints / 12)));
        const span = visibleSpan();
        panStart = idx - span / 2;
        renderSelectedInfo(points[idx]);
        render();
    }

    btnIn?.addEventListener('click', () => zoomAt(1.6, 0.5));
    btnOut?.addEventListener('click', () => zoomAt(1 / 1.6, 0.5));
    btnReset?.addEventListener('click', () => {
        zoom = 1;
        panStart = 0;
        focusedAnomalyPos = -1;
        render();
    });

    btnNext?.addEventListener('click', () => {
        if (!anomalyIndices.length) return;
        focusedAnomalyPos = (focusedAnomalyPos + 1) % anomalyIndices.length;
        focusIndex(anomalyIndices[focusedAnomalyPos]);
    });

    btnPrev?.addEventListener('click', () => {
        if (!anomalyIndices.length) return;
        focusedAnomalyPos = focusedAnomalyPos <= 0 ? anomalyIndices.length - 1 : focusedAnomalyPos - 1;
        focusIndex(anomalyIndices[focusedAnomalyPos]);
    });

    panInput?.addEventListener('input', (e) => {
        const span = visibleSpan();
        const maxPan = Math.max(0, (totalPoints - 1) - span);
        panStart = (Number(e.target.value) / 1000) * maxPan;
        render();
    });

    svg.addEventListener('wheel', (e) => {
        e.preventDefault();
        const rect = svg.getBoundingClientRect();
        const relX = Math.max(0, Math.min(1, ((e.clientX - rect.left) / rect.width * W - padL) / plotW));
        zoomAt(e.deltaY < 0 ? 1.35 : 1 / 1.35, relX);
    }, { passive: false });

    svg.addEventListener('mousedown', (e) => {
        if (e.target.tagName === 'circle') return;
        isDragging = true;
        dragStartX = e.clientX;
        dragStartPan = panStart;
        svg.style.cursor = 'grabbing';
    });

    window.addEventListener('mousemove', (e) => {
        if (!isDragging) return;
        const rect = svg.getBoundingClientRect();
        const dxIndices = ((dragStartX - e.clientX) / rect.width) * visibleSpan() * (W / plotW);
        panStart = dragStartPan + dxIndices;
        render();
    });

    window.addEventListener('mouseup', () => {
        if (isDragging) {
            isDragging = false;
            svg.style.cursor = 'grab';
        }
    });

    render();
})();

(function() {
    const STATUS_URL = '{{ route("ml.service.status") }}';
    let timer = null;
    let isChecking = false;

    function updateServiceUI(data) {
        const dot = document.getElementById('mlConnDot');
        const text = document.getElementById('mlConnText');
        const banner = document.getElementById('mlServiceBanner');
        const bannerIcon = document.getElementById('mlServiceBannerIcon');
        const bannerText = document.getElementById('mlServiceBannerText');

        const state = data.state || (data.online ? 'connected' : 'disconnected');
        if (text) text.textContent = 'Servicio ML: ' + (data.label || (data.online ? 'Conectado' : 'Desconectado'));

        if (dot) {
            dot.classList.remove('is-online', 'is-offline', 'is-starting');
            dot.style.background = '';
            if (state === 'connected') {
                dot.classList.add('is-online');
            } else if (state === 'starting') {
                dot.classList.add('is-starting');
                dot.style.background = '#f59e0b';
            } else {
                dot.classList.add('is-offline');
            }
        }

        if (banner && bannerIcon && bannerText) {
            if (state === 'connected') {
                banner.style.display = 'none';
            } else if (state === 'starting') {
                banner.className = 'alert alert-warning';
                bannerIcon.className = 'fas fa-spinner fa-spin mr-1';
                bannerText.textContent = 'Iniciando servicio Python de Machine Learning automáticamente... El estado se actualizará en unos segundos.';
                banner.style.display = 'block';
            } else {
                banner.className = 'alert alert-danger';
                bannerIcon.className = 'fas fa-exclamation-circle mr-1';
                bannerText.textContent = (data.label || 'Desconectado') + (data.error ? (': ' + data.error) : '. Reintentando conexión automáticamente...');
                banner.style.display = 'block';
            }
        }
    }

    function scheduleNext(ms) {
        if (timer) clearTimeout(timer);
        timer = setTimeout(checkStatus, ms);
    }

    function checkStatus() {
        if (isChecking || document.hidden) {
            scheduleNext(3000);
            return;
        }
        isChecking = true;
        fetch(STATUS_URL, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(data => {
                updateServiceUI(data);
                scheduleNext(data.online ? 10000 : (data.retry_after_ms || 2000));
            })
            .catch(() => {
                updateServiceUI({ online: false, state: 'error', label: 'Error de comunicación' });
                scheduleNext(4000);
            })
            .finally(() => { isChecking = false; });
    }

    document.addEventListener('DOMContentLoaded', () => {
        const initialText = (document.getElementById('mlConnText') || {}).textContent || '';
        const initialDelay = initialText.includes('Conectado') ? 10000 : 1500;
        scheduleNext(initialDelay);
    });

    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) checkStatus();
    });

    window.addEventListener('beforeunload', () => {
        if (timer) clearTimeout(timer);
    });
})();
</script>
@endpush
