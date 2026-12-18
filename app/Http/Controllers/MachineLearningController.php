<?php

namespace App\Http\Controllers;

use App\Models\Alerta;
use App\Models\Area;
use App\Models\Auditoria;
use App\Models\Incidente;
use App\Models\MlAnalysis;
use App\Models\MlAnalysisRun;
use App\Models\Sensor;
use App\Models\SensorData;
use App\Services\MachineLearningService;
use App\Support\TableQuery;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MachineLearningController extends Controller
{
    public const TIMEZONE = 'America/La_Paz';

    public const PERIOD_PRESETS = [
        'all' => 'Todo el histórico',
        'hoy' => 'Hoy',
        'ayer' => 'Ayer',
        'ultimos_7_dias' => 'Últimos 7 días',
        'ultimos_15_dias' => 'Últimos 15 días',
        'ultimos_30_dias' => 'Últimos 30 días',
        'ultimos_90_dias' => 'Últimos 90 días',
        'esta_semana' => 'Esta semana',
        'semana_anterior' => 'Semana anterior',
        'este_mes' => 'Este mes',
        'mes_anterior' => 'Mes anterior',
        'ultimos_6_meses' => 'Últimos 6 meses',
        'este_anio' => 'Este año',
        'anio_anterior' => 'Año anterior',
        'personalizado' => 'Rango de fechas personalizado',
    ];

    public const COMPARISON_PRESETS = [
        'mitades_automaticas' => 'Automático (Mitad Anterior vs. Mitad Reciente)',
        'hoy_vs_ayer' => 'Hoy frente a Ayer',
        'semana_actual_vs_anterior' => 'Esta semana frente a la Semana anterior',
        'mes_actual_vs_anterior' => 'Este mes frente al Mes anterior',
        'anio_actual_vs_anterior' => 'Este año frente al Año anterior',
        'personalizado' => 'Dos rangos de fechas personalizados',
    ];

    public const REPORT_TYPES = [
        '1' => '1. Informe estadístico general de condiciones mineras',
        '2' => '2. Informe de anomalías detectadas',
        '3' => '3. Informe comparativo por sensor',
        '4' => '4. Informe de riesgos y anomalías por zona',
        '5' => '5. Informe diario de monitoreo IA / ML',
        '6' => '6. Informe semanal de monitoreo IA / ML',
        '7' => '7. Informe mensual de monitoreo IA / ML',
        '8' => '8. Informe anual de monitoreo IA / ML',
        '9' => '9. Informe comparativo entre períodos y evolución temporal',
        '10' => '10. Informe de evaluación y rendimiento de modelos ML',
        'A' => 'A. Informe general de condiciones mineras',
        'B' => 'B. Informe de anomalías detectadas',
        'C' => 'C. Informe comparativo de sensores',
        'D' => 'D. Informe de evolución temporal',
        'E' => 'E. Informe de riesgos por zona',
        'F' => 'F. Informe de rendimiento de modelos ML',
        'G' => 'G. Informe de análisis por período',
        'H' => 'H. Informe de sensores con lecturas anormales',
    ];

    public const COMPARABLE_VARIABLES = [
        'co' => [
            'label' => 'Monóxido de Carbono (CO)',
            'unit' => 'ppm / ADC',
            'ref_min' => 0.0,
            'ref_max' => 25.0,
            'keys' => ['mq7_co', 'co_conc_ppm', 'co'],
        ],
        'gases' => [
            'label' => 'Concentración de Gases / Etileno',
            'unit' => 'ppm / ADC',
            'ref_min' => 0.0,
            'ref_max' => 25.0,
            'keys' => ['mq135_aire', 'ethylene_conc_ppm', 'gases'],
        ],
        'metano' => [
            'label' => 'Metano (CH4)',
            'unit' => 'ppm',
            'ref_min' => 0.0,
            'ref_max' => 180.0,
            'keys' => ['methane_conc_ppm', 'ch4', 'ch_1'],
        ],
        'temperatura' => [
            'label' => 'Temperatura',
            'unit' => '°C',
            'ref_min' => 35.5,
            'ref_max' => 37.8,
            'keys' => ['Body Temperature (°C)', 'body_temp_c', 'temperatura'],
        ],
        'humedad' => [
            'label' => 'Humedad Relativa / Precisión',
            'unit' => '%',
            'ref_min' => 30.0,
            'ref_max' => 85.0,
            'keys' => ['humedad', 'Data Accuracy (%)', 'data_accuracy_pct'],
        ],
        'oxigeno' => [
            'label' => 'Oxígeno / Saturación SpO2',
            'unit' => '%',
            'ref_min' => 92.0,
            'ref_max' => 100.0,
            'keys' => ['SpO2 Level (%)', 'spo2_pct', 'oxigeno'],
        ],
        'vibraciones' => [
            'label' => 'Vibraciones / Movimientos de Tierra',
            'unit' => 'mm/s · mag',
            'ref_min' => 0.0,
            'ref_max' => 10.0,
            'keys' => ['vibracion', 'size_ordinal', 'fatality_count', 'fatality_log1p'],
        ],
        'ritmo_cardiaco' => [
            'label' => 'Frecuencia Cardíaca',
            'unit' => 'bpm',
            'ref_min' => 50.0,
            'ref_max' => 120.0,
            'keys' => ['Heart Rate (bpm)', 'heart_rate_bpm'],
        ],
    ];

    public function __construct(private readonly MachineLearningService $mlService)
    {
    }

    public function serviceStatus()
    {
        $status = $this->mlService->statusWithAutoStart(true);

        return response()->json([
            'online' => (bool) ($status['online'] ?? false),
            'state' => $status['state'] ?? (($status['online'] ?? false) ? 'connected' : 'disconnected'),
            'label' => $status['label'] ?? (($status['online'] ?? false) ? 'Conectado' : 'Desconectado'),
            'error' => $status['error'] ?? null,
            'retry_after_ms' => $status['retry_after_ms'] ?? 10000,
            'checked_at' => now()->format('H:i:s'),
        ]);
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $restrictedAreaId = ($user && $user->hasRole('administrador-area') && !$user->hasRole('administrador-principal'))
            ? $user->trabajador?->area_id
            : null;

        // 1. Resolver filtro de período en zona horaria America/La_Paz y validar fechas
        $resolvedPeriod = $this->resolveDatePeriod($request);
        $dateFilterError = $resolvedPeriod['error'];

        $baseQuery = MlAnalysis::with(['area', 'sensorData', 'user'])
            ->leftJoin('areas', 'ml_analyses.area_id', '=', 'areas.id')
            ->select('ml_analyses.*');

        if ($restrictedAreaId) {
            $baseQuery->where(function ($q) use ($restrictedAreaId) {
                $q->where('ml_analyses.area_id', $restrictedAreaId)
                    ->orWhere('ml_analyses.origin_scope', 'kaggle_experimental');
            });
        }

        if ($request->filled('origin_scope')) {
            $baseQuery->where('ml_analyses.origin_scope', $request->input('origin_scope'));
        }
        if ($request->filled('source_type')) {
            $baseQuery->where('ml_analyses.source_type', $request->input('source_type'));
        }
        if ($request->filled('algorithm')) {
            $baseQuery->where('ml_analyses.algorithm', $request->input('algorithm'));
        }
        if ($request->filled('area_id')) {
            $baseQuery->where('ml_analyses.area_id', $request->input('area_id'));
        }
        if ($request->filled('zona_nivel')) {
            $baseQuery->where('areas.nivel', $request->input('zona_nivel'));
        }
        if ($request->filled('status')) {
            $baseQuery->where('ml_analyses.status', $request->input('status'));
        }
        if ($request->filled('sensor_id')) {
            $sensorObj = Sensor::find((int) $request->input('sensor_id'));
            if ($sensorObj) {
                $baseQuery->where(function ($q) use ($sensorObj) {
                    $q->where('ml_analyses.area_id', $sensorObj->area_id)
                        ->orWhere('ml_analyses.description', 'like', '%' . $sensorObj->device_id . '%');
                });
            }
        }

        // Clonar query antes del filtro de fecha para calcular también el período anterior equivalente
        $preDateQuery = clone $baseQuery;

        if ($resolvedPeriod['start'] && !$dateFilterError) {
            $baseQuery->where('ml_analyses.analyzed_at', '>=', $resolvedPeriod['start']->format('Y-m-d H:i:s'));
        }
        if ($resolvedPeriod['end'] && !$dateFilterError) {
            $baseQuery->where('ml_analyses.analyzed_at', '<=', $resolvedPeriod['end']->format('Y-m-d H:i:s'));
        }

        if ($request->filled('q')) {
            TableQuery::applySearch($baseQuery, $request->input('q'), [
                'ml_analyses.source_type',
                'ml_analyses.description',
                'ml_analyses.expert_status',
                'ml_analyses.technical_notes',
                'ml_analyses.analysis_uuid',
                'areas.nombre',
            ]);
        }

        // Clonar ANTES del filtro de clasificación para que las gráficas conserven el contexto temporal completo
        $chartContextQuery = clone $baseQuery;
        $activeClassification = $request->input('classification');

        if ($request->filled('classification')) {
            $baseQuery->where('ml_analyses.classification', $activeClassification);
        }

        // Estadísticas sobre el conjunto filtrado completo (antes de paginar)
        $allStatsRows = (clone $baseQuery)->get([
            'ml_analyses.id',
            'ml_analyses.analysis_uuid',
            'ml_analyses.source_type',
            'ml_analyses.origin_scope',
            'ml_analyses.algorithm',
            'ml_analyses.ml_prediction',
            'ml_analyses.classification',
            'ml_analyses.anomaly_score',
            'ml_analyses.analyzed_at',
            'ml_analyses.recorded_at',
            'ml_analyses.area_id',
            'ml_analyses.sensor_data_id',
            'ml_analyses.user_id',
            'ml_analyses.raw_values',
            'ml_analyses.processed_values',
            'ml_analyses.contributing_variables',
            'ml_analyses.expert_status',
            'ml_analyses.attention_level',
            'ml_analyses.status',
        ]);

        $totalCount = $allStatsRows->count();
        $normalCount = $allStatsRows->where('ml_prediction', 1)->count();
        $anomalyCount = $allStatsRows->where('ml_prediction', -1)->count();
        $anomalyPercentage = $totalCount > 0 ? round(($anomalyCount / $totalCount) * 100, 2) : 0.0;
        $lastAnalysis = $allStatsRows->sortByDesc('analyzed_at')->first()?->analyzed_at;

        // Sensores conectados vs desconectados y estado de BD
        $allSensors = Sensor::with('area')
            ->when($restrictedAreaId, fn ($q) => $q->where('area_id', $restrictedAreaId))
            ->get();
        $connectedSensorsCount = $allSensors->filter(fn ($s) => (bool) $s->activo && strtolower((string) ($s->estado ?? 'activo')) === 'activo')->count();
        $disconnectedSensorsCount = max(0, $allSensors->count() - $connectedSensorsCount);
        $dbStatus = $this->checkDatabaseStatus();
        $anomalyTrend = $this->computeAnomalyTrend($allStatsRows);

        // Top variables que originaron anomalías
        $varCounts = [];
        foreach ($allStatsRows->where('ml_prediction', -1) as $row) {
            foreach ((array) $row->contributing_variables as $var) {
                $varCounts[$var] = ($varCounts[$var] ?? 0) + 1;
            }
        }
        arsort($varCounts);
        $topVariables = array_slice($varCounts, 0, 8, true);

        // Resultados agrupados por área (si existe esa relación)
        $byAreaRows = MlAnalysis::query()
            ->join('areas', 'ml_analyses.area_id', '=', 'areas.id')
            ->when($restrictedAreaId, fn ($q) => $q->where('ml_analyses.area_id', $restrictedAreaId))
            ->selectRaw('areas.id as area_id, areas.nombre as area_nombre, areas.nivel as area_nivel, COUNT(*) as total, SUM(CASE WHEN ml_prediction = -1 THEN 1 ELSE 0 END) as anomalias')
            ->groupBy('areas.id', 'areas.nombre', 'areas.nivel')
            ->orderByDesc('anomalias')
            ->orderByDesc('total')
            ->get();

        $sourceLabels = MachineLearningService::SOURCE_LABELS;
        $experimentalSources = MachineLearningService::EXPERIMENTAL_SOURCES;

        // Datos reales para el explorador interactivo de puntuaciones
        $seriesRows = $chartContextQuery
            ->with('area')
            ->orderBy('ml_analyses.analyzed_at', 'desc')
            ->orderBy('ml_analyses.id', 'desc')
            ->limit(150)
            ->get([
                'ml_analyses.id',
                'ml_analyses.analyzed_at',
                'ml_analyses.anomaly_score',
                'ml_analyses.ml_prediction',
                'ml_analyses.classification',
                'ml_analyses.source_type',
                'ml_analyses.origin_scope',
                'ml_analyses.area_id',
                'ml_analyses.contributing_variables',
                'ml_analyses.description',
            ])
            ->reverse()
            ->values();

        $chartPoints = $seriesRows->map(function ($row, $idx) use ($sourceLabels) {
            return [
                'idx' => $idx,
                'id' => $row->id,
                'analyzed_at' => optional($row->analyzed_at)->timezone(self::TIMEZONE)->format('d/m/Y H:i:s') ?? '—',
                'score' => round((float) $row->anomaly_score, 6),
                'pred' => (int) $row->ml_prediction,
                'classification' => (string) $row->classification,
                'source_type' => (string) $row->source_type,
                'source_label' => $sourceLabels[$row->source_type] ?? $row->source_type,
                'origin_scope' => (string) $row->origin_scope,
                'area' => $row->area->nombre ?? 'Externa / Global',
                'variables' => array_values((array) ($row->contributing_variables ?? [])),
                'description' => (string) $row->description,
                'url' => route('ml.show', $row),
            ];
        })->values()->all();

        $scoreValues = $allStatsRows->pluck('anomaly_score')->map(fn ($v) => (float) $v)->values()->all();
        $histogramBins = $this->buildScoreHistogram($scoreValues);

        // Ordenamiento y paginación uniforme
        $sort = TableQuery::sort($request, [
            'id' => 'ml_analyses.id',
            'analyzed_at' => 'ml_analyses.analyzed_at',
            'origin_scope' => 'ml_analyses.origin_scope',
            'source_type' => 'ml_analyses.source_type',
            'algorithm' => 'ml_analyses.algorithm',
            'area' => 'areas.nombre',
            'classification' => 'ml_analyses.classification',
            'anomaly_score' => 'ml_analyses.anomaly_score',
            'expert_status' => 'ml_analyses.expert_status',
            'status' => 'ml_analyses.status',
        ], 'analyzed_at', 'desc');
        TableQuery::applySort($baseQuery, $sort, 'ml_analyses.id', 'desc');

        $perPage = TableQuery::perPage($request);
        $analyses = $baseQuery->paginate($perPage)->withQueryString();

        // Estado del servicio Python (con inicio automático no bloqueante) y métricas experimentales locales
        $health = $this->mlService->statusWithAutoStart(true);
        $modelStatus = $health['online'] ? ($this->mlService->modelStatus()['data'] ?? null) : null;
        $metricsBySource = [
            'kaggle_landslide_catalog' => $this->readLocalJson(base_path('machine_learning/outputs/training_metrics.json')),
            'kaggle_gas_sensor_array' => $this->readLocalJson(base_path('machine_learning/outputs/training_metrics_gas.json')),
            'kaggle_worker_vitals' => $this->readLocalJson(base_path('machine_learning/outputs/training_metrics_vitals.json')),
        ];
        $localMetrics = $metricsBySource['kaggle_landslide_catalog'] ?? collect($metricsBySource)->filter()->first();
        $localInspection = $this->readLocalJson(base_path('machine_learning/outputs/dataset_inspection.json'));
        $inspectionsBySource = [
            'kaggle_landslide_catalog' => $localInspection,
            'kaggle_gas_sensor_array' => $this->readLocalJson(base_path('machine_learning/outputs/dataset_inspection_gas.json')),
            'kaggle_worker_vitals' => $this->readLocalJson(base_path('machine_learning/outputs/dataset_inspection_vitals.json')),
        ];
        $modularBenchmarks = $this->readLocalJson(base_path('machine_learning/outputs/model_benchmarks.json'))
            ?? ($modelStatus['modular_benchmarks'] ?? ['catalog' => [], 'benchmarks_by_source' => []]);

        $areas = Area::where('activo', true)->orderBy('nombre')->get();
        $mineLevels = $areas->pluck('nivel')->filter()->unique()->sortByDesc(fn ($n) => is_numeric($n) ? (int) $n : -999999)->values();

        // Secciones analíticas avanzadas (Secciones 1 a 8)
        $executionHistory = $this->buildExecutionHistory($request, $allStatsRows);
        $comparativeData = $this->buildComparativeAnalytics($request, $allStatsRows, $allSensors, $areas, $preDateQuery);
        $temporalAndRisk = $this->buildTemporalAndRiskAnalytics($request, $allStatsRows, $modularBenchmarks);
        $statisticalSummary = $this->buildStatisticalDashboardSummary(
            $allStatsRows,
            $preDateQuery,
            $resolvedPeriod,
            $allSensors,
            $areas,
            $executionHistory['runs'] ?? collect(),
            $temporalAndRisk['timeline'] ?? []
        );
        $statisticalCharts = $this->buildStatisticalChartsData(
            $allStatsRows,
            $byAreaRows,
            $comparativeData,
            $temporalAndRisk
        );

        $reportTypes = self::REPORT_TYPES;
        $periodPresets = self::PERIOD_PRESETS;
        $comparisonPresets = self::COMPARISON_PRESETS;
        $comparableVariables = self::COMPARABLE_VARIABLES;
        $activeTab = $request->input('tab', 'resumen');

        return view('ml.index', compact(
            'analyses',
            'sort',
            'perPage',
            'areas',
            'mineLevels',
            'allSensors',
            'health',
            'dbStatus',
            'modelStatus',
            'localMetrics',
            'metricsBySource',
            'localInspection',
            'inspectionsBySource',
            'modularBenchmarks',
            'sourceLabels',
            'experimentalSources',
            'activeClassification',
            'activeTab',
            'resolvedPeriod',
            'dateFilterError',
            'periodPresets',
            'comparisonPresets',
            'totalCount',
            'normalCount',
            'anomalyCount',
            'anomalyPercentage',
            'connectedSensorsCount',
            'disconnectedSensorsCount',
            'anomalyTrend',
            'lastAnalysis',
            'topVariables',
            'byAreaRows',
            'seriesRows',
            'chartPoints',
            'histogramBins',
            'statisticalSummary',
            'statisticalCharts',
            'comparativeData',
            'temporalAndRisk',
            'executionHistory',
            'reportTypes',
            'comparableVariables'
        ));
    }

    public function show(MlAnalysis $analysis)
    {
        $user = auth()->user();
        if ($user && $user->hasRole('administrador-area') && !$user->hasRole('administrador-principal')) {
            $areaId = $user->trabajador?->area_id;
            if ($analysis->origin_scope !== 'kaggle_experimental' && (int) $analysis->area_id !== (int) $areaId) {
                abort(403, 'No tienes permiso para consultar análisis de otra área.');
            }
        }

        $analysis->load(['area', 'sensorData', 'user']);
        $relatedRun = Schema::hasTable('ml_analysis_runs')
            ? MlAnalysisRun::where('source_type', $analysis->source_type)
                ->orderByDesc('executed_at')
                ->first()
            : null;
        $sourceMetrics = match ($analysis->source_type) {
            'kaggle_gas_sensor_array' => $this->readLocalJson(base_path('machine_learning/outputs/training_metrics_gas.json')),
            'kaggle_worker_vitals' => $this->readLocalJson(base_path('machine_learning/outputs/training_metrics_vitals.json')),
            default => $this->readLocalJson(base_path('machine_learning/outputs/training_metrics.json')),
        };

        return view('ml.show', compact('analysis', 'relatedRun', 'sourceMetrics'));
    }

    public function analyzeKaggle(Request $request)
    {
        $allowedCsv = implode(',', MachineLearningService::EXPERIMENTAL_SOURCES);
        $validated = $request->validate([
            'source_type' => "nullable|string|in:{$allowedCsv}",
            'limit' => 'nullable|integer|min:1|max:100',
            'offset' => 'nullable|integer|min:0|max:60000',
        ]);

        $sourceType = (string) ($validated['source_type'] ?? 'kaggle_landslide_catalog');
        $res = $this->mlService->analyzeKaggleSample(
            limit: (int) ($validated['limit'] ?? 20),
            offset: (int) ($validated['offset'] ?? 0),
            userId: auth()->id(),
            sourceType: $sourceType,
        );

        if (!$res['success']) {
            return redirect()->route('ml.index')->with('error', $res['message']);
        }

        $sourceLabel = MachineLearningService::SOURCE_LABELS[$sourceType] ?? $sourceType;
        $redirectParams = $request->filled('source_type') ? ['source_type' => $sourceType] : [];
        return redirect()->route('ml.index', $redirectParams)->with(
            'success',
            "Análisis experimental ({$sourceLabel}) completado: {$res['total_analyzed']} procesados, {$res['anomaly_count']} atípicos detectados, {$res['saved_count']} guardados ({$res['skipped_duplicates']} ya registrados)."
        );
    }

    public function analyzeSensors(Request $request)
    {
        $validated = $request->validate([
            'limit' => 'nullable|integer|min:1|max:50',
            'area_id' => 'nullable|integer|exists:areas,id',
            'sensor_source' => 'nullable|string|in:porco_sensors_gases,porco_sensors_vitals,porco_sensors_structural',
        ]);

        $user = auth()->user();
        $areaId = $validated['area_id'] ?? null;
        if ($user && $user->hasRole('administrador-area') && !$user->hasRole('administrador-principal')) {
            $areaId = $user->trabajador?->area_id;
        }

        $sensorSource = $validated['sensor_source'] ?? 'porco_sensors_gases';
        $limit = (int) ($validated['limit'] ?? 20);
        $res = match ($sensorSource) {
            'porco_sensors_vitals' => $this->mlService->analyzePorcoVitalSensorData(limit: $limit, areaId: $areaId, userId: auth()->id()),
            'porco_sensors_structural' => $this->mlService->analyzePorcoStructuralSensorData(limit: $limit, areaId: $areaId, userId: auth()->id()),
            default => $this->mlService->analyzePorcoGasSensorData(limit: $limit, areaId: $areaId, userId: auth()->id()),
        };

        if (!$res['success']) {
            return redirect()->route('ml.index')->with('error', $res['message']);
        }

        return redirect()->route('ml.index')->with(
            'success',
            "Sensores de Porco analizados: {$res['total_analyzed']} lecturas, {$res['anomaly_count']} atípicas, {$res['saved_count']} nuevas registradas."
        );
    }

    public function train(Request $request)
    {
        $allowedCsv = implode(',', MachineLearningService::EXPERIMENTAL_SOURCES);
        $validated = $request->validate([
            'source_type' => "nullable|string|in:{$allowedCsv}",
            'n_estimators' => 'required|integer|min:10|max:500',
            'contamination' => 'required|numeric|min:0.005|max:0.25',
            'random_state' => 'required|integer|min:0|max:99999',
        ]);

        $sourceType = (string) ($validated['source_type'] ?? 'kaggle_landslide_catalog');
        $role = auth()->user()?->getRoleNames()->first() ?? 'administrador-principal';
        $res = $this->mlService->trainKaggle(
            nEstimators: (int) $validated['n_estimators'],
            contamination: (float) $validated['contamination'],
            randomState: (int) $validated['random_state'],
            userRole: $role,
            sourceType: $sourceType,
            userId: auth()->id(),
        );

        if (!$res['success']) {
            return redirect()->route('ml.index')->with('error', $res['message']);
        }

        Auditoria::create([
            'Id_Usuario' => auth()->id(),
            'Accion' => 'entrenar_modelo_ml',
            'Tabla_Afectada' => 'ml_analyses',
            'Id_Registro' => null,
            'Detalle' => json_encode($validated, JSON_UNESCAPED_UNICODE),
            'IP_Origen' => $request->ip(),
            'Fecha' => now(),
        ]);

        $sourceLabel = MachineLearningService::SOURCE_LABELS[$sourceType] ?? $sourceType;
        $redirectParams = $request->filled('source_type') ? ['source_type' => $sourceType] : [];
        return redirect()->route('ml.index', $redirectParams)->with(
            'success',
            "Modelo Isolation Forest ({$sourceLabel}) entrenado y actualizado correctamente."
        );
    }

    /**
     * Sección 7: Generación y exportación de los 10 tipos de informes técnicos IA / ML en PDF y Excel.
     */
    public function exportReport(Request $request)
    {
        $allowedTypes = implode(',', array_keys(self::REPORT_TYPES));
        $validated = $request->validate([
            'report_type' => "nullable|string|in:{$allowedTypes}",
            'format' => 'nullable|string|in:pdf,excel',
            'period_preset' => 'nullable|string|max:40',
            'origin_scope' => 'nullable|string|in:kaggle_experimental,porco_sensors',
            'source_type' => 'nullable|string|max:60',
            'area_id' => 'nullable|integer|exists:areas,id',
            'sensor_id' => 'nullable|integer',
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'run_id' => 'nullable|integer',
        ]);

        $reportType = (string) ($validated['report_type'] ?? '1');
        $format = (string) ($validated['format'] ?? 'pdf');
        $reportTitle = self::REPORT_TYPES[$reportType] ?? self::REPORT_TYPES['1'];

        $user = auth()->user();
        $restrictedAreaId = ($user && $user->hasRole('administrador-area') && !$user->hasRole('administrador-principal'))
            ? $user->trabajador?->area_id
            : null;

        // Aplicar preset temporal automático para informes Diario (5), Semanal (6), Mensual (7), Anual (8) si no se envió fecha
        $nowTz = Carbon::now(self::TIMEZONE);
        $resolvedPeriod = $this->resolveDatePeriod($request);
        if (!$request->filled('fecha_inicio') && !$request->filled('period_preset')) {
            if ($reportType === '5') {
                $resolvedPeriod['start'] = $nowTz->copy()->startOfDay();
                $resolvedPeriod['end'] = $nowTz->copy()->endOfDay();
                $resolvedPeriod['label'] = 'Informe Diario (' . $nowTz->format('d/m/Y') . ')';
            } elseif ($reportType === '6') {
                $resolvedPeriod['start'] = $nowTz->copy()->startOfWeek();
                $resolvedPeriod['end'] = $nowTz->copy()->endOfWeek();
                $resolvedPeriod['label'] = 'Informe Semanal (' . $resolvedPeriod['start']->format('d/m/Y') . ' al ' . $resolvedPeriod['end']->format('d/m/Y') . ')';
            } elseif ($reportType === '7') {
                $resolvedPeriod['start'] = $nowTz->copy()->startOfMonth();
                $resolvedPeriod['end'] = $nowTz->copy()->endOfMonth();
                $resolvedPeriod['label'] = 'Informe Mensual (' . $nowTz->format('m/Y') . ')';
            } elseif ($reportType === '8') {
                $resolvedPeriod['start'] = $nowTz->copy()->startOfYear();
                $resolvedPeriod['end'] = $nowTz->copy()->endOfYear();
                $resolvedPeriod['label'] = 'Informe Anual (' . $nowTz->format('Y') . ')';
            }
        }

        $query = MlAnalysis::with(['area', 'sensorData', 'user'])->orderByDesc('analyzed_at');
        if ($restrictedAreaId) {
            $query->where(function ($q) use ($restrictedAreaId) {
                $q->where('area_id', $restrictedAreaId)->orWhere('origin_scope', 'kaggle_experimental');
            });
        }
        if (!empty($validated['origin_scope'])) {
            $query->where('origin_scope', $validated['origin_scope']);
        }
        if (!empty($validated['source_type'])) {
            $query->where('source_type', $validated['source_type']);
        }
        if (!empty($validated['area_id'])) {
            $query->where('area_id', $validated['area_id']);
        }
        if ($resolvedPeriod['start'] && !$resolvedPeriod['error']) {
            $query->where('analyzed_at', '>=', $resolvedPeriod['start']->format('Y-m-d H:i:s'));
        }
        if ($resolvedPeriod['end'] && !$resolvedPeriod['error']) {
            $query->where('analyzed_at', '<=', $resolvedPeriod['end']->format('Y-m-d H:i:s'));
        }
        if (in_array($reportType, ['2', 'B', 'H'], true)) {
            $query->where('ml_prediction', -1);
        }

        $rows = $query->limit(250)->get();
        $totalCount = $rows->count();
        $normalCount = $rows->where('ml_prediction', 1)->count();
        $anomalyCount = $rows->where('ml_prediction', -1)->count();
        $anomalyPct = $totalCount > 0 ? round(($anomalyCount / $totalCount) * 100, 2) : 0.0;

        $porcoCount = $rows->where('origin_scope', 'porco_sensors')->count();
        $expCount = $rows->where('origin_scope', 'kaggle_experimental')->count();

        $sensors = Sensor::with('area')
            ->when($restrictedAreaId, fn ($q) => $q->where('area_id', $restrictedAreaId))
            ->get();
        $areas = Area::where('activo', true)->orderBy('nombre')->get();
        $modularBenchmarks = $this->readLocalJson(base_path('machine_learning/outputs/model_benchmarks.json')) ?? [];

        $comparative = $this->buildComparativeAnalytics($request, $rows, $sensors, $areas);
        $temporalAndRisk = $this->buildTemporalAndRiskAnalytics($request, $rows, $modularBenchmarks);

        $variablesAnalyzed = $rows->pluck('variables_analyzed')->flatten()->filter()->unique()->values()->all();
        $recommendations = $this->buildTechnicalRecommendations($reportType, $anomalyCount, $anomalyPct, $porcoCount, $expCount);

        $reportData = [
            'project_name' => 'Sistema de Monitoreo de Minas y Detección de Riesgos – Centro Minero Porco Illapa',
            'generated_at' => $nowTz->format('d/m/Y H:i:s') . ' (America/La_Paz)',
            'generated_by' => $user?->name ?? 'Sistema Automatizado',
            'report_type' => $reportType,
            'report_title' => $reportTitle,
            'report_objective' => $this->reportObjectiveDescription($reportType),
            'methodology' => 'Aprendizaje no supervisado mediante Isolation Forest (imputación mediana + RobustScaler) complementado con evaluación determinística de umbrales del Sistema Experto y contraste modular (LOF, Random Forest y Gradient Boosting).',
            'period_analyzed' => $resolvedPeriod['label'],
            'model_used' => 'Isolation Forest (principal) + Evaluación Modular (LOF / Random Forest / Gradient Boosting) + Sistema Experto',
            'total_records' => $totalCount,
            'normal_count' => $normalCount,
            'anomaly_count' => $anomalyCount,
            'anomaly_pct' => $anomalyPct,
            'porco_count' => $porcoCount,
            'experimental_count' => $expCount,
            'sensors_involved' => $sensors,
            'variables_analyzed' => $variablesAnalyzed,
            'rows' => $rows,
            'comparative' => $comparative,
            'temporal' => $temporalAndRisk,
            'benchmarks' => $modularBenchmarks,
            'recommendations' => $recommendations,
            'conclusions' => $this->buildReportConclusions($totalCount, $normalCount, $anomalyCount, $anomalyPct, $porcoCount, $expCount),
            'source_labels' => MachineLearningService::SOURCE_LABELS,
        ];

        if ($format === 'excel') {
            return $this->downloadExcelSpreadsheet($reportData);
        }

        $pdf = Pdf::loadView('ml.report-pdf', $reportData)->setPaper('a4', 'portrait');
        $filename = "informe_ia_ml_tipo_{$reportType}_" . $nowTz->format('Ymd_His') . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Resuelve los 14 intervalos predefinidos o rango personalizado en zona horaria America/La_Paz.
     */
    private function resolveDatePeriod(Request $request): array
    {
        $now = Carbon::now(self::TIMEZONE);
        $preset = (string) $request->input('period_preset', 'all');
        $fIni = $request->input('fecha_inicio');
        $fFin = $request->input('fecha_fin');
        $hIni = $request->input('hora_inicio', '00:00');
        $hFin = $request->input('hora_fin', '23:59');

        if (($fIni || $fFin) && $preset === 'all') {
            $preset = 'personalizado';
        }

        $start = null;
        $end = null;
        $error = null;

        switch ($preset) {
            case 'hoy':
                $start = $now->copy()->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'ayer':
                $start = $now->copy()->subDay()->startOfDay();
                $end = $now->copy()->subDay()->endOfDay();
                break;
            case 'ultimos_7_dias':
                $start = $now->copy()->subDays(6)->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'ultimos_15_dias':
                $start = $now->copy()->subDays(14)->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'ultimos_30_dias':
                $start = $now->copy()->subDays(29)->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'ultimos_90_dias':
                $start = $now->copy()->subDays(89)->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'esta_semana':
                $start = $now->copy()->startOfWeek();
                $end = $now->copy()->endOfWeek();
                break;
            case 'semana_anterior':
                $start = $now->copy()->subWeek()->startOfWeek();
                $end = $now->copy()->subWeek()->endOfWeek();
                break;
            case 'este_mes':
                $start = $now->copy()->startOfMonth();
                $end = $now->copy()->endOfMonth();
                break;
            case 'mes_anterior':
                $start = $now->copy()->subMonthNoOverflow()->startOfMonth();
                $end = $now->copy()->subMonthNoOverflow()->endOfMonth();
                break;
            case 'ultimos_6_meses':
                $start = $now->copy()->subMonths(6)->startOfDay();
                $end = $now->copy()->endOfDay();
                break;
            case 'este_anio':
                $start = $now->copy()->startOfYear();
                $end = $now->copy()->endOfYear();
                break;
            case 'anio_anterior':
                $start = $now->copy()->subYear()->startOfYear();
                $end = $now->copy()->subYear()->endOfYear();
                break;
            case 'personalizado':
                try {
                    if ($fIni) {
                        $start = Carbon::parse($fIni . ' ' . ($hIni ?: '00:00') . ':00', self::TIMEZONE);
                    }
                    if ($fFin) {
                        $end = Carbon::parse($fFin . ' ' . ($hFin ?: '23:59') . ':59', self::TIMEZONE);
                    }
                } catch (Throwable) {
                    $error = 'El formato de fecha u hora ingresado no es válido.';
                }
                break;
            default:
                $preset = 'all';
                break;
        }

        if ($start && $end && $start->gt($end)) {
            $error = 'Validación temporal: La fecha/hora inicial no puede ser posterior a la fecha/hora final.';
        }

        // Calcular ventana inmediatamente anterior de igual duración para comparar variación
        $prevStart = null;
        $prevEnd = null;
        if ($start && $end && !$error) {
            $seconds = max(60, $start->diffInSeconds($end) + 1);
            $prevEnd = $start->copy()->subSecond();
            $prevStart = $prevEnd->copy()->subSeconds($seconds - 1);
        }

        $label = self::PERIOD_PRESETS[$preset] ?? 'Todo el histórico';
        if ($start && $end && !$error) {
            $label .= ' (' . $start->format('d/m/Y H:i') . ' a ' . $end->format('d/m/Y H:i') . ')';
        }

        return [
            'preset' => $preset,
            'start' => $start,
            'end' => $end,
            'prev_start' => $prevStart,
            'prev_end' => $prevEnd,
            'label' => $label,
            'error' => $error,
        ];
    }

    /**
     * Sección 2: Dashboard de Estadísticas (10 indicadores dinámicos + distinción de entidades).
     */
    private function buildStatisticalDashboardSummary(
        Collection $currentRows,
        $preDateQuery,
        array $resolvedPeriod,
        Collection $allSensors,
        Collection $areas,
        Collection $runs,
        array $timeline
    ): array {
        $totalRecords = $currentRows->count();
        $normals = $currentRows->where('ml_prediction', 1)->count();
        $anomalies = $currentRows->where('ml_prediction', -1)->count();
        $anomalyPct = $totalRecords > 0 ? round(($anomalies / $totalRecords) * 100, 2) : 0.0;

        // Ejecuciones del modelo en el período seleccionado
        $runsInPeriod = $runs;
        if ($resolvedPeriod['start'] && !$resolvedPeriod['error']) {
            $runsInPeriod = $runsInPeriod->filter(fn ($r) => $r->executed_at && $r->executed_at->gte($resolvedPeriod['start']));
        }
        if ($resolvedPeriod['end'] && !$resolvedPeriod['error']) {
            $runsInPeriod = $runsInPeriod->filter(fn ($r) => $r->executed_at && $r->executed_at->lte($resolvedPeriod['end']));
        }

        $distinctAreasAnalyzed = $currentRows->pluck('area_id')->filter()->unique()->count();
        $distinctSourcesAnalyzed = $currentRows->pluck('source_type')->filter()->unique()->count();
        $zonesAnalyzedCount = max($distinctAreasAnalyzed, $distinctSourcesAnalyzed);

        $distinctSensorDataIds = $currentRows->pluck('sensor_data_id')->filter()->unique()->count();
        $sensorsAnalyzedCount = $distinctSensorDataIds > 0 ? $distinctSensorDataIds : $allSensors->where('activo', true)->count();

        $bucketsCount = max(1, count($timeline));
        $avgAnomaliesPerPeriod = round($anomalies / $bucketsCount, 2);

        // Variación respecto al período anterior equivalente
        if ($resolvedPeriod['prev_start'] && $resolvedPeriod['prev_end']) {
            $prevRows = (clone $preDateQuery)
                ->where('ml_analyses.analyzed_at', '>=', $resolvedPeriod['prev_start']->format('Y-m-d H:i:s'))
                ->where('ml_analyses.analyzed_at', '<=', $resolvedPeriod['prev_end']->format('Y-m-d H:i:s'))
                ->get(['ml_analyses.id', 'ml_analyses.ml_prediction']);
            $prevTotal = $prevRows->count();
            $prevAnom = $prevRows->where('ml_prediction', -1)->count();
        } else {
            // Si está en "Todo el histórico", compara mitad reciente vs mitad anterior
            $sorted = $currentRows->sortBy(fn ($r) => optional($r->analyzed_at)->timestamp ?? 0)->values();
            $half = (int) floor($sorted->count() / 2);
            $prevSlice = $sorted->slice(0, $half);
            $currSlice = $sorted->slice($half);
            $prevTotal = $prevSlice->count();
            $prevAnom = $prevSlice->where('ml_prediction', -1)->count();
            $anomaliesForVar = $currSlice->where('ml_prediction', -1)->count();
            $totalForVar = $currSlice->count();
        }

        $currAnomForVar = $anomaliesForVar ?? $anomalies;
        $currTotalForVar = $totalForVar ?? $totalRecords;
        $prevRate = $prevTotal > 0 ? round(($prevAnom / $prevTotal) * 100, 2) : 0.0;
        $currRate = $currTotalForVar > 0 ? round(($currAnomForVar / $currTotalForVar) * 100, 2) : 0.0;
        $deltaRate = round($currRate - $prevRate, 2);
        $deltaCount = $currAnomForVar - $prevAnom;

        $varDirection = $deltaRate > 0.5 ? 'aumento' : ($deltaRate < -0.5 ? 'disminucion' : 'estable');
        $varLabel = $varDirection === 'aumento'
            ? "▲ +{$deltaRate}% respecto al período anterior"
            : ($varDirection === 'disminucion' ? "▼ {$deltaRate}% respecto al período anterior" : '= Sin variación significativa (0.0%)');

        // Conteos reales diferenciados del sistema (para no confundir ejecuciones ML con lecturas de sensores)
        $lecturaSensorCount = Schema::hasTable('lectura_sensor') ? DB::table('lectura_sensor')->count() : 0;
        $sensorDataCount = SensorData::count();
        $incidentesCount = Schema::hasTable('incidentes') ? Incidente::count() : 0;
        $alertasCount = Schema::hasTable('alertas') ? Alerta::count() : 0;

        return [
            'executions_count' => max(1, $runsInPeriod->count()),
            'total_records' => $totalRecords,
            'normal_count' => $normals,
            'anomaly_count' => $anomalies,
            'anomaly_percentage' => $anomalyPct,
            'sensors_analyzed' => $sensorsAnalyzedCount,
            'zones_analyzed' => $zonesAnalyzedCount,
            'avg_anomalies_per_period' => $avgAnomaliesPerPeriod,
            'variation' => [
                'direction' => $varDirection,
                'delta_rate_pct' => $deltaRate,
                'delta_count' => $deltaCount,
                'prev_total' => $prevTotal,
                'prev_anomalies' => $prevAnom,
                'prev_rate_pct' => $prevRate,
                'curr_rate_pct' => $currRate,
                'label' => $varLabel,
            ],
            'entity_distinction' => [
                'model_executions' => $runs->count(),
                'analyzed_records' => MlAnalysis::count(),
                'individual_sensor_readings' => $sensorDataCount + $lecturaSensorCount,
                'registered_incidents_alerts' => $incidentesCount + $alertasCount,
            ],
        ];
    }

    /**
     * Sección 3: Datos estructurados para los 7 Gráficos Estadísticos Interactivos.
     */
    private function buildStatisticalChartsData(
        Collection $rows,
        Collection $byAreaRows,
        array $comparativeData,
        array $temporalAndRisk
    ): array {
        $total = $rows->count();
        $normals = $rows->where('ml_prediction', 1)->count();
        $anomalies = $rows->where('ml_prediction', -1)->count();

        // Gráfico 1 y 7: Anomalías por fecha y distribución temporal
        $timeline = $temporalAndRisk['timeline'] ?? [];

        // Gráfico 2: Distribución Dona (Normales vs Anómalos)
        $distribution = [
            'normals' => $normals,
            'anomalies' => $anomalies,
            'normal_pct' => $total > 0 ? round(($normals / $total) * 100, 1) : 0.0,
            'anomaly_pct' => $total > 0 ? round(($anomalies / $total) * 100, 1) : 0.0,
        ];

        // Gráfico 3: Anomalías por zona / fuente
        $zonesChart = [];
        foreach ($byAreaRows as $ar) {
            $zonesChart[] = [
                'label' => $ar->area_nombre . ' (Niv. ' . $ar->area_nivel . ')',
                'total' => (int) $ar->total,
                'anomalies' => (int) $ar->anomalias,
                'rate_pct' => $ar->total > 0 ? round(($ar->anomalias / $ar->total) * 100, 1) : 0.0,
            ];
        }
        if (empty($zonesChart)) {
            foreach ($rows->groupBy('source_type') as $src => $items) {
                $cTotal = $items->count();
                $cAnom = $items->where('ml_prediction', -1)->count();
                $zonesChart[] = [
                    'label' => MachineLearningService::SOURCE_LABELS[$src] ?? $src,
                    'total' => $cTotal,
                    'anomalies' => $cAnom,
                    'rate_pct' => $cTotal > 0 ? round(($cAnom / $cTotal) * 100, 1) : 0.0,
                ];
            }
        }

        // Gráfico 4: Anomalías y valores máximos por sensor
        $sensorBars = array_slice($comparativeData['sensor_comparisons'] ?? [], 0, 12);

        // Gráfico 5: Evolución de variables ambientales (SOLO las que realmente existen en los registros)
        $existingEnvVariables = [];
        foreach (self::COMPARABLE_VARIABLES as $vKey => $vCfg) {
            $points = [];
            foreach ($rows->take(60) as $r) {
                $payload = array_merge(
                    is_array($r->processed_values) ? $r->processed_values : [],
                    is_array($r->raw_values) ? $r->raw_values : []
                );
                $val = $this->extractVariableFromPayload($payload, $vCfg['keys']);
                if ($val !== null) {
                    $points[] = [
                        'id' => $r->id,
                        'date' => optional($r->analyzed_at)->timezone(self::TIMEZONE)->format('d/m H:i') ?? '—',
                        'val' => round($val, 2),
                        'pred' => (int) $r->ml_prediction,
                    ];
                }
            }
            if (!empty($points)) {
                $vals = array_column($points, 'val');
                $existingEnvVariables[$vKey] = [
                    'key' => $vKey,
                    'label' => $vCfg['label'],
                    'unit' => $vCfg['unit'],
                    'ref_max' => $vCfg['ref_max'],
                    'count' => count($vals),
                    'min' => round(min($vals), 2),
                    'avg' => round(array_sum($vals) / count($vals), 2),
                    'max' => round(max($vals), 2),
                    'points' => array_slice(array_reverse($points), -25),
                ];
            }
        }

        return [
            'chart1_timeline' => $timeline,
            'chart2_distribution' => $distribution,
            'chart3_by_zone' => $zonesChart,
            'chart4_by_sensor' => $sensorBars,
            'chart5_existing_variables' => $existingEnvVariables,
            'chart6_period_comparison' => $comparativeData['period_comparison'] ?? [],
            'chart7_peak_distribution' => $temporalAndRisk['peak_periods'] ?? [],
        ];
    }

    private function checkDatabaseStatus(): array
    {
        try {
            $conn = DB::connection();
            $conn->getPdo();
            return [
                'online' => true,
                'driver' => strtoupper($conn->getDriverName()),
                'database' => $conn->getDatabaseName(),
            ];
        } catch (Throwable) {
            return [
                'online' => false,
                'driver' => 'N/A',
                'database' => 'Desconectada',
            ];
        }
    }

    private function computeAnomalyTrend(Collection $rows): array
    {
        if ($rows->count() < 4) {
            return [
                'direction' => 'estable',
                'delta_pct' => 0.0,
                'recent_rate' => 0.0,
                'previous_rate' => 0.0,
                'label' => 'Estable (muestra inicial)',
            ];
        }

        $sorted = $rows->sortBy(fn ($r) => optional($r->analyzed_at)->timestamp ?? 0)->values();
        $mid = (int) floor($sorted->count() / 2);
        $prevHalf = $sorted->slice(0, $mid);
        $recentHalf = $sorted->slice($mid);

        $prevRate = $prevHalf->count() > 0 ? ($prevHalf->where('ml_prediction', -1)->count() / $prevHalf->count()) * 100 : 0.0;
        $recentRate = $recentHalf->count() > 0 ? ($recentHalf->where('ml_prediction', -1)->count() / $recentHalf->count()) * 100 : 0.0;
        $delta = round($recentRate - $prevRate, 2);

        $direction = $delta > 1.0 ? 'ascendente' : ($delta < -1.0 ? 'descendente' : 'estable');
        $label = $direction === 'ascendente'
            ? "+{$delta}% (Incremento)"
            : ($direction === 'descendente' ? "{$delta}% (Reducción)" : 'Estable (0.0%)');

        return [
            'direction' => $direction,
            'delta_pct' => $delta,
            'recent_rate' => round($recentRate, 2),
            'previous_rate' => round($prevRate, 2),
            'label' => $label,
        ];
    }

    /**
     * Sección 4: Análisis Comparativo (Sensores, Galerías/Zonas, Variables y Presets Período A vs Período B).
     */
    private function buildComparativeAnalytics(
        Request $request,
        Collection $analysisRows,
        Collection $sensors,
        Collection $areas,
        $preDateQuery = null
    ): array {
        $selectedVarKey = (string) $request->input('comp_variable', 'co');
        if (!isset(self::COMPARABLE_VARIABLES[$selectedVarKey])) {
            $selectedVarKey = 'co';
        }
        $varMeta = self::COMPARABLE_VARIABLES[$selectedVarKey];
        $filterNivel = $request->input('comp_nivel');
        $filterAreaId = $request->input('comp_area_id');
        $filterTipo = $request->input('comp_tipo_sensor');
        $filterSensorId = $request->input('comp_sensor_id');
        $compPreset = (string) $request->input('comp_preset', 'mitades_automaticas');

        $lecturasBySensor = Schema::hasTable('lectura_sensor')
            ? DB::table('lectura_sensor')->orderByDesc('Id_Lectura')->get()->groupBy('Id_Sensor')
            : collect();
        $sensorDataByDevice = SensorData::query()->orderByDesc('id')->limit(300)->get()->groupBy('device_id');

        $sensorComparisons = [];
        foreach ($sensors as $sensor) {
            $area = $sensor->area;
            $nivel = $area?->nivel ?? 'Sin nivel';
            $tipo = $this->inferSensorCategory($sensor->device_id, $sensor->nombre);

            if ($filterNivel && (string) $nivel !== (string) $filterNivel) {
                continue;
            }
            if ($filterAreaId && (int) $sensor->area_id !== (int) $filterAreaId) {
                continue;
            }
            if ($filterTipo && $tipo !== $filterTipo) {
                continue;
            }
            if ($filterSensorId && (int) $sensor->id !== (int) $filterSensorId) {
                continue;
            }

            $values = [];
            foreach ($sensorDataByDevice->get($sensor->device_id, collect()) as $sd) {
                $payload = is_array($sd->payload) ? $sd->payload : [];
                $v = $this->extractVariableFromPayload($payload, $varMeta['keys']);
                if ($v !== null) {
                    $values[] = $v;
                }
            }
            if (empty($values)) {
                foreach ($lecturasBySensor->get($sensor->id, collect()) as $l) {
                    if (is_numeric($l->Valor)) {
                        $values[] = (float) $l->Valor;
                    }
                }
            }

            $hasRealReadings = !empty($values);
            $minVal = $hasRealReadings ? round(min($values), 2) : null;
            $maxVal = $hasRealReadings ? round(max($values), 2) : null;
            $avgVal = $hasRealReadings ? round(array_sum($values) / count($values), 2) : null;
            $refMax = $this->referenceThresholdForType($tipo, $varMeta['ref_max']);
            $exceedCount = count(array_filter($values, fn ($val) => $val > $refMax));

            $sensorComparisons[] = [
                'sensor_id' => $sensor->id,
                'device_id' => $sensor->device_id,
                'nombre' => $sensor->nombre ?: $sensor->device_id,
                'tipo' => $tipo,
                'nivel' => $nivel,
                'galeria' => $area?->nombre ?? 'Sin asignar',
                'readings_count' => count($values),
                'anomalies_count' => $exceedCount,
                'min' => $minVal,
                'max' => $maxVal,
                'avg' => $avgVal,
                'ref_max' => $refMax,
                'exceeds_ref' => $maxVal !== null && $maxVal > $refMax,
                'has_real_readings' => $hasRealReadings,
            ];
        }

        $varSeries = [];
        foreach ($analysisRows as $row) {
            $raw = is_array($row->raw_values) ? $row->raw_values : [];
            $proc = is_array($row->processed_values) ? $row->processed_values : [];
            $val = $this->extractVariableFromPayload(array_merge($proc, $raw), $varMeta['keys']);
            if ($val !== null) {
                $varSeries[] = [
                    'id' => $row->id,
                    'date' => optional($row->analyzed_at)->timezone(self::TIMEZONE)->format('Y-m-d H:i') ?? '—',
                    'timestamp' => optional($row->analyzed_at)->timestamp ?? 0,
                    'val' => round($val, 3),
                    'pred' => (int) $row->ml_prediction,
                    'source_type' => $row->source_type,
                    'area_id' => $row->area_id,
                ];
            }
        }

        $varNumbers = array_column($varSeries, 'val');
        $varSummary = [
            'variable_key' => $selectedVarKey,
            'label' => $varMeta['label'],
            'unit' => $varMeta['unit'],
            'ref_min' => $varMeta['ref_min'],
            'ref_max' => $varMeta['ref_max'],
            'count' => count($varNumbers),
            'min' => !empty($varNumbers) ? round(min($varNumbers), 3) : null,
            'max' => !empty($varNumbers) ? round(max($varNumbers), 3) : null,
            'avg' => !empty($varNumbers) ? round(array_sum($varNumbers) / count($varNumbers), 3) : null,
            'series' => array_slice($varSeries, -40),
        ];

        // 3. Comparación entre Dos Períodos (Período A vs Período B)
        $nowTz = Carbon::now(self::TIMEZONE);
        $sourceCollection = $preDateQuery
            ? (clone $preDateQuery)->limit(600)->get(['ml_analyses.id', 'ml_analyses.ml_prediction', 'ml_analyses.anomaly_score', 'ml_analyses.analyzed_at', 'ml_analyses.raw_values', 'ml_analyses.processed_values'])
            : $analysisRows;
        $sortedRows = $sourceCollection->sortBy(fn ($r) => optional($r->analyzed_at)->timestamp ?? 0)->values();

        $startA = $request->input('comp_start_a');
        $endA = $request->input('comp_end_a');
        $startB = $request->input('comp_start_b');
        $endB = $request->input('comp_end_b');

        if ($compPreset === 'hoy_vs_ayer') {
            $aIni = $nowTz->copy()->subDay()->startOfDay();
            $aFin = $nowTz->copy()->subDay()->endOfDay();
            $bIni = $nowTz->copy()->startOfDay();
            $bFin = $nowTz->copy()->endOfDay();
            $rowsA = $sortedRows->filter(fn ($r) => $r->analyzed_at && $r->analyzed_at->between($aIni, $aFin));
            $rowsB = $sortedRows->filter(fn ($r) => $r->analyzed_at && $r->analyzed_at->between($bIni, $bFin));
            $labelA = 'Ayer (' . $aIni->format('d/m/Y') . ')';
            $labelB = 'Hoy (' . $bIni->format('d/m/Y') . ')';
        } elseif ($compPreset === 'semana_actual_vs_anterior') {
            $aIni = $nowTz->copy()->subWeek()->startOfWeek();
            $aFin = $nowTz->copy()->subWeek()->endOfWeek();
            $bIni = $nowTz->copy()->startOfWeek();
            $bFin = $nowTz->copy()->endOfWeek();
            $rowsA = $sortedRows->filter(fn ($r) => $r->analyzed_at && $r->analyzed_at->between($aIni, $aFin));
            $rowsB = $sortedRows->filter(fn ($r) => $r->analyzed_at && $r->analyzed_at->between($bIni, $bFin));
            $labelA = 'Semana Anterior (' . $aIni->format('d/m') . '–' . $aFin->format('d/m') . ')';
            $labelB = 'Esta Semana (' . $bIni->format('d/m') . '–' . $bFin->format('d/m') . ')';
        } elseif ($compPreset === 'mes_actual_vs_anterior') {
            $aIni = $nowTz->copy()->subMonthNoOverflow()->startOfMonth();
            $aFin = $nowTz->copy()->subMonthNoOverflow()->endOfMonth();
            $bIni = $nowTz->copy()->startOfMonth();
            $bFin = $nowTz->copy()->endOfMonth();
            $rowsA = $sortedRows->filter(fn ($r) => $r->analyzed_at && $r->analyzed_at->between($aIni, $aFin));
            $rowsB = $sortedRows->filter(fn ($r) => $r->analyzed_at && $r->analyzed_at->between($bIni, $bFin));
            $labelA = 'Mes Anterior (' . $aIni->format('m/Y') . ')';
            $labelB = 'Este Mes (' . $bIni->format('m/Y') . ')';
        } elseif ($compPreset === 'anio_actual_vs_anterior') {
            $aIni = $nowTz->copy()->subYear()->startOfYear();
            $aFin = $nowTz->copy()->subYear()->endOfYear();
            $bIni = $nowTz->copy()->startOfYear();
            $bFin = $nowTz->copy()->endOfYear();
            $rowsA = $sortedRows->filter(fn ($r) => $r->analyzed_at && $r->analyzed_at->between($aIni, $aFin));
            $rowsB = $sortedRows->filter(fn ($r) => $r->analyzed_at && $r->analyzed_at->between($bIni, $bFin));
            $labelA = 'Año Anterior (' . $aIni->format('Y') . ')';
            $labelB = 'Este Año (' . $bIni->format('Y') . ')';
        } elseif ($startA && $endA && $startB && $endB) {
            $compPreset = 'personalizado';
            $rowsA = $sortedRows->filter(fn ($r) => $r->analyzed_at && $r->analyzed_at->format('Y-m-d') >= $startA && $r->analyzed_at->format('Y-m-d') <= $endA);
            $rowsB = $sortedRows->filter(fn ($r) => $r->analyzed_at && $r->analyzed_at->format('Y-m-d') >= $startB && $r->analyzed_at->format('Y-m-d') <= $endB);
            $labelA = "Período A ({$startA} a {$endA})";
            $labelB = "Período B ({$startB} a {$endB})";
        } else {
            $half = (int) floor($analysisRows->count() / 2);
            $sortedCurrent = $analysisRows->sortBy(fn ($r) => optional($r->analyzed_at)->timestamp ?? 0)->values();
            $rowsA = $sortedCurrent->slice(0, max(1, $half));
            $rowsB = $sortedCurrent->slice(max(1, $half));
            $labelA = 'Período A (Mitad Anterior)';
            $labelB = 'Período B (Mitad Reciente)';
        }

        $statsA = $this->summarizePeriodGroup($rowsA, $varMeta['keys']);
        $statsB = $this->summarizePeriodGroup($rowsB, $varMeta['keys']);

        // Variación tanto en proporción (%) como en cantidad absoluta
        $anomalyCountDiff = $statsB['anomalies'] - $statsA['anomalies'];
        $anomalyCountDiffPct = $statsA['anomalies'] > 0
            ? round((($statsB['anomalies'] - $statsA['anomalies']) / $statsA['anomalies']) * 100, 2)
            : ($statsB['anomalies'] > 0 ? 100.0 : 0.0);

        $anomalyRateDiffPts = round($statsB['anomaly_rate'] - $statsA['anomaly_rate'], 2);
        $pctChangeAnomalies = $statsA['anomaly_rate'] > 0
            ? round((($statsB['anomaly_rate'] - $statsA['anomaly_rate']) / $statsA['anomaly_rate']) * 100, 2)
            : ($statsB['anomaly_rate'] > 0 ? 100.0 : 0.0);

        $pctChangeVar = ($statsA['var_avg'] !== null && abs($statsA['var_avg']) > 1e-6 && $statsB['var_avg'] !== null)
            ? round((($statsB['var_avg'] - $statsA['var_avg']) / abs($statsA['var_avg'])) * 100, 2)
            : 0.0;

        return [
            'comp_preset' => $compPreset,
            'selected_variable' => $selectedVarKey,
            'variable_summary' => $varSummary,
            'sensor_comparisons' => array_slice($sensorComparisons, 0, 20),
            'period_comparison' => [
                'label_a' => $labelA,
                'label_b' => $labelB,
                'period_a' => $statsA,
                'period_b' => $statsB,
                'anomaly_count_diff' => $anomalyCountDiff,
                'anomaly_count_diff_pct' => $anomalyCountDiffPct,
                'anomaly_rate_diff_pts' => $anomalyRateDiffPts,
                'anomaly_rate_diff_pct' => $pctChangeAnomalies,
                'variable_avg_diff_pct' => $pctChangeVar,
            ],
        ];
    }

    private function summarizePeriodGroup(Collection $rows, array $varKeys): array
    {
        $total = $rows->count();
        $anomalies = $rows->where('ml_prediction', -1)->count();
        $normals = max(0, $total - $anomalies);
        $rate = $total > 0 ? round(($anomalies / $total) * 100, 2) : 0.0;
        $meanScore = $total > 0 ? round((float) $rows->avg('anomaly_score'), 4) : 0.0;

        $vals = [];
        foreach ($rows as $r) {
            $raw = is_array($r->raw_values) ? $r->raw_values : [];
            $proc = is_array($r->processed_values) ? $r->processed_values : [];
            $v = $this->extractVariableFromPayload(array_merge($proc, $raw), $varKeys);
            if ($v !== null) {
                $vals[] = $v;
            }
        }

        return [
            'total' => $total,
            'normals' => $normals,
            'anomalies' => $anomalies,
            'anomaly_rate' => $rate,
            'mean_score' => $meanScore,
            'var_avg' => !empty($vals) ? round(array_sum($vals) / count($vals), 3) : null,
            'var_max' => !empty($vals) ? round(max($vals), 3) : null,
            'var_min' => !empty($vals) ? round(min($vals), 3) : null,
        ];
    }

    /**
     * Sección 5: Análisis Temporal (Por Hora, Diario, Semanal, Mensual, Personalizado) e Índice / Estimación de Riesgos.
     */
    private function buildTemporalAndRiskAnalytics(
        Request $request,
        Collection $analysisRows,
        array $modularBenchmarks
    ): array {
        $granularity = (string) $request->input('temp_granularity', 'diario');
        if (!in_array($granularity, ['hora', 'diario', 'semanal', 'mensual', 'personalizado'], true)) {
            $granularity = 'diario';
        }

        $buckets = [];
        foreach ($analysisRows as $row) {
            $dt = ($row->recorded_at ?? $row->analyzed_at ?? now())->copy()->timezone(self::TIMEZONE);
            if ($granularity === 'hora') {
                $key = $dt->format('Y-m-d H:00');
            } elseif ($granularity === 'mensual') {
                $key = $dt->format('Y-m');
            } elseif ($granularity === 'semanal') {
                $key = $dt->format('o-\WW');
            } else {
                $key = $dt->format('Y-m-d');
            }

            if (!isset($buckets[$key])) {
                $buckets[$key] = [
                    'period' => $key,
                    'total' => 0,
                    'normals' => 0,
                    'anomalies' => 0,
                    'scores' => [],
                    'temp_vals' => [],
                    'gas_vals' => [],
                    'hum_vals' => [],
                    'vib_vals' => [],
                ];
            }

            $buckets[$key]['total']++;
            if ((int) $row->ml_prediction === -1) {
                $buckets[$key]['anomalies']++;
            } else {
                $buckets[$key]['normals']++;
            }
            $buckets[$key]['scores'][] = (float) $row->anomaly_score;

            $payload = array_merge(
                is_array($row->processed_values) ? $row->processed_values : [],
                is_array($row->raw_values) ? $row->raw_values : []
            );

            if (($v = $this->extractVariableFromPayload($payload, self::COMPARABLE_VARIABLES['temperatura']['keys'])) !== null) {
                $buckets[$key]['temp_vals'][] = $v;
            }
            if (($v = $this->extractVariableFromPayload($payload, array_merge(self::COMPARABLE_VARIABLES['co']['keys'], self::COMPARABLE_VARIABLES['gases']['keys']))) !== null) {
                $buckets[$key]['gas_vals'][] = $v;
            }
            if (($v = $this->extractVariableFromPayload($payload, self::COMPARABLE_VARIABLES['humedad']['keys'])) !== null) {
                $buckets[$key]['hum_vals'][] = $v;
            }
            if (($v = $this->extractVariableFromPayload($payload, self::COMPARABLE_VARIABLES['vibraciones']['keys'])) !== null) {
                $buckets[$key]['vib_vals'][] = $v;
            }
        }

        ksort($buckets);
        $timeline = [];
        foreach ($buckets as $b) {
            $ratePct = $b['total'] > 0 ? round(($b['anomalies'] / $b['total']) * 100, 2) : 0.0;
            $minScore = !empty($b['scores']) ? min($b['scores']) : 0.0;
            $severityComponent = $minScore < 0 ? min(50.0, abs($minScore) * 280.0) : 0.0;
            $rateComponent = min(50.0, $ratePct * 1.25);
            $riskIndex = round($severityComponent + $rateComponent, 1);

            $riskLevel = $riskIndex >= 75 ? 'CRITICO' : ($riskIndex >= 50 ? 'ALTO' : ($riskIndex >= 25 ? 'MODERADO' : 'BAJO'));

            $timeline[] = [
                'period' => $b['period'],
                'total' => $b['total'],
                'normals' => $b['normals'],
                'anomalies' => $b['anomalies'],
                'anomaly_rate_pct' => $ratePct,
                'temp_avg' => !empty($b['temp_vals']) ? round(array_sum($b['temp_vals']) / count($b['temp_vals']), 2) : null,
                'gas_avg' => !empty($b['gas_vals']) ? round(array_sum($b['gas_vals']) / count($b['gas_vals']), 2) : null,
                'hum_avg' => !empty($b['hum_vals']) ? round(array_sum($b['hum_vals']) / count($b['hum_vals']), 2) : null,
                'vib_avg' => !empty($b['vib_vals']) ? round(array_sum($b['vib_vals']) / count($b['vib_vals']), 2) : null,
                'risk_index' => $riskIndex,
                'risk_level' => $riskLevel,
            ];
        }

        $peakPeriods = collect($timeline)->sortByDesc('anomalies')->sortByDesc('risk_index')->take(6)->values()->all();
        $overallRiskIndex = !empty($timeline) ? round(collect($timeline)->avg('risk_index'), 1) : 0.0;
        $overallRiskLevel = $overallRiskIndex >= 75 ? 'CRITICO' : ($overallRiskIndex >= 50 ? 'ALTO' : ($overallRiskIndex >= 25 ? 'MODERADO' : 'BAJO'));

        $activeSource = (string) ($request->input('source_type') ?: ($analysisRows->first()?->source_type ?? 'kaggle_landslide_catalog'));
        $sourceBench = $modularBenchmarks['benchmarks_by_source'][$activeSource] ?? null;
        $rfModel = collect($sourceBench['models'] ?? [])->firstWhere('model_key', 'RandomForest');
        $hasCalibratedProbability = (bool) ($rfModel['supervised_metrics_available'] ?? false);

        return [
            'granularity' => $granularity,
            'timeline' => array_slice($timeline, -35),
            'peak_periods' => $peakPeriods,
            'overall_risk_index' => $overallRiskIndex,
            'overall_risk_level' => $overallRiskLevel,
            'probabilistic_estimation' => [
                'available' => $hasCalibratedProbability,
                'source_type' => $activeSource,
                'estimated_at' => Carbon::now(self::TIMEZONE)->format('d/m/Y H:i'),
                'horizon' => 'Ventana operativa inmediata (próximo lote / turno de monitoreo)',
                'mean_probability_pct' => $hasCalibratedProbability && isset($rfModel['mean_predicted_probability'])
                    ? round(((float) $rfModel['mean_predicted_probability']) * 100, 2)
                    : null,
                'model_name' => $hasCalibratedProbability ? 'Random Forest Classifier (Supervisado Validado)' : null,
                'f1_score' => $rfModel['f1_score'] ?? null,
                'precision' => $rfModel['precision'] ?? null,
                'recall' => $rfModel['recall'] ?? null,
                'reference_label_source' => $rfModel['reference_label_source'] ?? null,
                'top_features' => $rfModel['top_features'] ?? [],
                'limitation_note' => $hasCalibratedProbability
                    ? 'Probabilidad estimada sobre conjunto de validación con etiquetas de referencia del dataset. No reemplaza la inspección física en galería.'
                    : 'Esta fuente no dispone de etiquetas supervisadas balanceadas (evento vs. no-evento). Cumpliendo el rigor metodológico, no se inventan porcentajes de probabilidad y se reporta el Índice de Riesgo Operativo (0-100) junto con la tendencia de anomalías de Isolation Forest.',
            ],
        ];
    }

    /**
     * Sección 6: Historial de ejecuciones de análisis y comparador de corridas.
     */
    private function buildExecutionHistory(Request $request, Collection $analysisRows): array
    {
        if (!Schema::hasTable('ml_analysis_runs')) {
            return ['runs' => collect(), 'comparison' => null];
        }

        if (MlAnalysisRun::count() === 0 && $analysisRows->isNotEmpty()) {
            $grouped = $analysisRows->groupBy(fn ($r) => $r->source_type . '|' . optional($r->analyzed_at)->format('Y-m-d H:i'));
            $seq = 1;
            foreach ($grouped->take(15) as $items) {
                $first = $items->first();
                $total = $items->count();
                $anom = $items->where('ml_prediction', -1)->count();
                MlAnalysisRun::create([
                    'run_code' => 'HIST-' . optional($first->analyzed_at)->format('Ymd-Hi') . '-' . str_pad((string) $seq++, 2, '0', STR_PAD_LEFT),
                    'run_type' => 'analysis',
                    'algorithm' => $first->algorithm ?: 'IsolationForest',
                    'source_type' => $first->source_type,
                    'origin_scope' => $first->origin_scope,
                    'area_id' => $first->area_id,
                    'user_id' => $first->user_id,
                    'total_records' => $total,
                    'normal_count' => $total - $anom,
                    'anomaly_count' => $anom,
                    'saved_count' => $total,
                    'duplicate_count' => 0,
                    'anomaly_rate' => $total > 0 ? round($anom / $total, 4) : 0,
                    'execution_time_ms' => 180,
                    'parameters' => ['source_type' => $first->source_type, 'batch_size' => $total],
                    'status' => 'COMPLETADO',
                    'notes' => 'Ejecución histórica consolidada desde registros almacenados en ml_analyses.',
                    'executed_at' => $first->analyzed_at ?? now(),
                ]);
            }
        }

        $runsQuery = MlAnalysisRun::with(['user', 'area'])
            ->orderByDesc('executed_at')
            ->orderByDesc('id');

        if ($request->filled('run_code')) {
            $runsQuery->where('run_code', 'like', '%' . trim((string) $request->input('run_code')) . '%');
        }
        if ($request->filled('run_status')) {
            $runsQuery->where('status', $request->input('run_status'));
        }
        if ($request->filled('source_type')) {
            $runsQuery->where('source_type', $request->input('source_type'));
        }

        $runs = $runsQuery->limit(50)->get();

        $runAId = $request->input('compare_run_a');
        $runBId = $request->input('compare_run_b');
        $runA = $runAId ? $runs->firstWhere('id', (int) $runAId) : $runs->get(1);
        $runB = $runBId ? $runs->firstWhere('id', (int) $runBId) : $runs->get(0);

        $comparison = null;
        if ($runA && $runB) {
            $comparison = [
                'run_a' => $runA,
                'run_b' => $runB,
                'diff_records' => $runB->total_records - $runA->total_records,
                'diff_anomalies' => $runB->anomaly_count - $runA->anomaly_count,
                'diff_rate_pct' => round(($runB->anomaly_rate - $runA->anomaly_rate) * 100, 2),
                'same_source' => $runA->source_type === $runB->source_type,
                'same_algorithm' => $runA->algorithm === $runB->algorithm,
            ];
        }

        return [
            'runs' => $runs,
            'comparison' => $comparison,
        ];
    }

    private function extractVariableFromPayload(array $payload, array $candidateKeys): ?float
    {
        foreach ($candidateKeys as $k) {
            if (array_key_exists($k, $payload) && is_numeric($payload[$k])) {
                return (float) $payload[$k];
            }
        }
        return null;
    }

    private function inferSensorCategory(string $deviceId, ?string $nombre): string
    {
        $raw = strtolower($deviceId . ' ' . ($nombre ?? ''));
        if (str_contains($raw, 'gas') || str_contains($raw, 'co') || str_contains($raw, 'mq')) {
            return 'gases_toxicos';
        }
        if (str_contains($raw, 'vital') || str_contains($raw, 'bpm') || str_contains($raw, 'pulso')) {
            return 'signos_vitales';
        }
        return 'movimiento_tierra';
    }

    private function referenceThresholdForType(string $tipo, float $defaultMax): float
    {
        return match ($tipo) {
            'gases_toxicos' => 25.0,
            'signos_vitales' => 120.0,
            'movimiento_tierra' => 10.0,
            default => $defaultMax,
        };
    }

    private function reportObjectiveDescription(string $reportType): string
    {
        return match ($reportType) {
            '1', 'A' => 'Evaluar integralmente el estado estadístico, la distribución de anomalías y la evaluación del Sistema Experto en las observaciones procesadas.',
            '2', 'B', 'H' => 'Documentar detalladamente las observaciones catalogadas como atípicas (-1) por Isolation Forest y las variables que originaron la desviación.',
            '3', 'C' => 'Comparar el comportamiento de los sensores instalados frente a los valores normativos de referencia por nivel y galería.',
            '4', 'E' => 'Identificar las zonas y galerías mineras con mayor incidencia de anomalías e índice de riesgo operativo.',
            '5' => 'Presentar el balance diario de monitoreo inteligente de condiciones mineras y detección temprana de anomalías.',
            '6' => 'Analizar la evolución semanal de observaciones normales, atípicas y tendencias de variables críticas.',
            '7' => 'Consolidar las métricas mensuales de estabilidad, concentración de gases, signos vitales y desempeño algorítmico.',
            '8' => 'Evaluar el comportamiento anual acumulado de anomalías y la efectividad del monitoreo inteligente.',
            '9', 'D', 'G' => 'Contrastar la variación absoluta y porcentual de anomalías y variables ambientales entre distintos períodos.',
            '10', 'F' => 'Auditar el rendimiento técnico, sensibilidad a la contaminación, tiempos de respuesta y métricas de los modelos de Machine Learning.',
            default => 'Proporcionar evidencia técnica verificable para apoyar la toma de decisiones preventivas en seguridad minera.',
        };
    }

    private function buildReportConclusions(
        int $totalCount,
        int $normalCount,
        int $anomalyCount,
        float $anomalyPct,
        int $porcoCount,
        int $expCount
    ): array {
        return [
            "Se procesaron un total de {$totalCount} observaciones válidas, registrando {$normalCount} dentro del rango estadístico habitual y {$anomalyCount} observaciones atípicas ({$anomalyPct}%).",
            "Del lote incluido en el informe, {$porcoCount} registros corresponden a telemetría de sensores del Centro Minero Porco Illapa y {$expCount} registros corresponden a datasets experimentales de referencia (Kaggle/NASA/UCI).",
            'La combinación del modelo no supervisado Isolation Forest con las reglas determinísticas del Sistema Experto permite priorizar la atención técnica sin generar falsas alarmas de colapso o accidente.',
        ];
    }

    private function buildTechnicalRecommendations(
        string $reportType,
        int $anomalyCount,
        float $anomalyPct,
        int $porcoCount,
        int $expCount
    ): array {
        $recs = [];
        if ($anomalyCount > 0) {
            $recs[] = "Se detectaron {$anomalyCount} observaciones atípicas ({$anomalyPct}% del lote). Se recomienda inspección técnica prioritaria de las variables contribuyentes antes de emitir alarma operativa.";
        } else {
            $recs[] = 'No se registraron observaciones fuera del patrón estadístico normal en el período filtrado; mantener frecuencia estándar de muestreo.';
        }

        if ($porcoCount > 0) {
            $recs[] = "Las {$porcoCount} lecturas provenientes de sensores reales del Centro Minero Porco Illapa deben contrastarse siempre con los umbrales determinísticos del Sistema Experto (MQ-7 / MQ-135 / vibración).";
        }
        if ($expCount > 0) {
            $recs[] = "Los {$expCount} registros experimentales (Kaggle / NASA / UCI) cumplen fines de calibración y evaluación algorítmica; no deben reportarse como incidentes físicos ocurridos en las galerías de Porco Illapa.";
        }
        if (in_array($reportType, ['10', 'F'], true)) {
            $recs[] = 'Mantener Isolation Forest como detector no supervisado principal y emplear Random Forest / Gradient Boosting únicamente cuando se disponga de etiquetas verificadas de campo.';
        }

        return $recs;
    }

    private function downloadExcelSpreadsheet(array $data)
    {
        $filename = 'informe_ia_ml_tipo_' . $data['report_type'] . '_' . Carbon::now(self::TIMEZONE)->format('Ymd_His') . '.xls';
        $sourceLabels = $data['source_labels'];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">' . "\n";
        $xml .= '<Worksheet ss:Name="Informe IA ML">' . "\n" . '<Table>' . "\n";

        $addRow = function (array $cells) use (&$xml) {
            $xml .= '<Row>';
            foreach ($cells as $cell) {
                $escaped = htmlspecialchars((string) $cell, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $xml .= '<Cell><Data ss:Type="String">' . $escaped . '</Data></Cell>';
            }
            $xml .= '</Row>' . "\n";
        };

        $addRow([$data['project_name']]);
        $addRow(['Tipo de Informe', $data['report_title']]);
        $addRow(['Objetivo del Análisis', $data['report_objective'] ?? '']);
        $addRow(['Metodología Aplicada', $data['methodology'] ?? '']);
        $addRow(['Fecha de Generación', $data['generated_at'], 'Generado por', $data['generated_by']]);
        $addRow(['Período Analizado', $data['period_analyzed'], 'Algoritmo Utilizado', $data['model_used']]);
        $addRow([
            'Total Procesados', $data['total_records'],
            'Normales (1)', $data['normal_count'],
            'Anómalos (-1)', $data['anomaly_count'],
            'Porcentaje Anomalías', $data['anomaly_pct'] . '%',
        ]);
        $addRow([
            'Registros Reales Porco Illapa', $data['porco_count'],
            'Registros Experimentales (Kaggle/UCI)', $data['experimental_count'],
            'Variables Analizadas', implode(', ', $data['variables_analyzed']),
        ]);
        $addRow(['Nota Metodológica', 'Los datos experimentales (Kaggle/NASA/UCI) se distinguen estrictamente de las mediciones reales de Porco Illapa. La puntuación decision_function de Isolation Forest es un indicador relativo de atipicidad y no equivale a probabilidad directa de accidente.']);
        $addRow([]);
        $addRow(['CONCLUSIONES']);
        foreach (($data['conclusions'] ?? []) as $conc) {
            $addRow(['- ' . $conc]);
        }
        $addRow([]);
        $addRow(['RECOMENDACIONES TÉCNICAS']);
        foreach ($data['recommendations'] as $rec) {
            $addRow(['- ' . $rec]);
        }
        $addRow([]);
        $addRow(['ID', 'Fecha Análisis', 'Ámbito (Real vs Experimental)', 'Fuente / Dataset', 'Galería / Área', 'Modelo', 'Clasificación ML', 'Score (decision_function)', 'Sistema Experto', 'Variables Contribuyentes', 'Descripción']);

        foreach ($data['rows'] as $row) {
            $addRow([
                '#' . $row->id,
                optional($row->analyzed_at)->timezone(self::TIMEZONE)->format('d/m/Y H:i:s') ?? '—',
                $row->origin_scope === 'porco_sensors' ? 'REAL - Sensores Porco Illapa' : 'EXPERIMENTAL - Kaggle / UCI',
                $sourceLabels[$row->source_type] ?? $row->source_type,
                $row->area->nombre ?? 'Externa / Global',
                $row->algorithm ?: 'IsolationForest',
                $row->ml_prediction === -1 ? 'Anómala (-1)' : 'Normal (1)',
                number_format((float) $row->anomaly_score, 5),
                $row->expert_status ?? 'NO_EVALUADO',
                implode(', ', (array) ($row->contributing_variables ?? [])),
                $row->description,
            ]);
        }

        $xml .= '</Table></Worksheet></Workbook>';

        return response($xml, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function readLocalJson(string $path): ?array
    {
        if (!File::exists($path)) {
            return null;
        }
        $decoded = json_decode((string) File::get($path), true);
        return is_array($decoded) ? $decoded : null;
    }

    private function buildScoreHistogram(array $scores): array
    {
        $bins = [
            ['label' => '< -0.10', 'min' => -INF, 'max' => -0.10, 'count' => 0, 'is_anomaly' => true],
            ['label' => '-0.10 a 0.00', 'min' => -0.10, 'max' => 0.00, 'count' => 0, 'is_anomaly' => true],
            ['label' => '0.00 a 0.08', 'min' => 0.00, 'max' => 0.08, 'count' => 0, 'is_anomaly' => false],
            ['label' => '0.08 a 0.16', 'min' => 0.08, 'max' => 0.16, 'count' => 0, 'is_anomaly' => false],
            ['label' => '>= 0.16', 'min' => 0.16, 'max' => INF, 'count' => 0, 'is_anomaly' => false],
        ];
        foreach ($scores as $s) {
            foreach ($bins as &$bin) {
                if ($s >= $bin['min'] && $s < $bin['max']) {
                    $bin['count']++;
                    break;
                }
            }
        }
        return $bins;
    }
}
