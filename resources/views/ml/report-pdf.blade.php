<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $report_title }}</title>
    <style>
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.45;
            margin: 18px;
        }
        .header {
            border-bottom: 3px solid #6b1d3a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header h1 {
            font-size: 15px;
            color: #1e1b4b;
            margin: 0 0 4px 0;
        }
        .header h2 {
            font-size: 13px;
            color: #6b1d3a;
            margin: 0 0 6px 0;
        }
        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .meta-grid td {
            padding: 5px 8px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            font-size: 10px;
        }
        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .kpi-table th, .kpi-table td {
            border: 1px solid #94a3b8;
            padding: 7px;
            text-align: center;
        }
        .kpi-table th {
            background: #1e1b4b;
            color: #ffffff;
            font-size: 10px;
            text-transform: uppercase;
        }
        .kpi-val {
            font-size: 14px;
            font-weight: bold;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #1e1b4b;
            background: #e2e8f0;
            padding: 5px 8px;
            margin: 14px 0 8px 0;
            border-left: 4px solid #6b1d3a;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .data-table th, .data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            font-size: 9.5px;
            text-align: left;
        }
        .data-table th {
            background: #334155;
            color: #ffffff;
        }
        .badge-anom {
            color: #b91c1c;
            font-weight: bold;
        }
        .badge-norm {
            color: #15803d;
            font-weight: bold;
        }
        .notice-box {
            border: 1px solid #f59e0b;
            background: #fffbeb;
            padding: 8px 10px;
            margin-bottom: 12px;
            font-size: 10px;
        }
        .bar-wrap {
            width: 100%;
            background: #e2e8f0;
            height: 8px;
        }
        .bar-fill {
            height: 8px;
            background: #6b1d3a;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $project_name }}</h1>
        <h2>{{ $report_title }}</h2>
        <div style="font-size: 10px; color: #475569;">
            Fecha de generación: <strong>{{ $generated_at }}</strong> · Generado por: <strong>{{ $generated_by }}</strong>
        </div>
    </div>

    <table class="meta-grid">
        <tr>
            <td><strong>Período Analizado:</strong> {{ $period_analyzed }}</td>
            <td><strong>Algoritmo Utilizado:</strong> {{ $model_used }}</td>
        </tr>
        <tr>
            <td><strong>Objetivo del Análisis:</strong> {{ $report_objective ?? 'Evaluación estadística y detección de anomalías.' }}</td>
            <td><strong>Metodología Aplicada:</strong> {{ $methodology ?? 'Isolation Forest + Sistema Experto.' }}</td>
        </tr>
        <tr>
            <td><strong>Sensores Involucrados en Sistema:</strong> {{ count($sensors_involved) }} registrados ({{ collect($sensors_involved)->where('activo', true)->count() }} activos)</td>
            <td><strong>Variables Analizadas:</strong> {{ !empty($variables_analyzed) ? implode(', ', array_slice($variables_analyzed, 0, 12)) : 'Todas las variables del perfil activo' }}</td>
        </tr>
    </table>

    <table class="kpi-table">
        <thead>
            <tr>
                <th>Registros Procesados</th>
                <th>Normales (1)</th>
                <th>Anómalos (-1)</th>
                <th>% Anomalías</th>
                <th>Sensores Reales Porco</th>
                <th>Registros Experimentales</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="kpi-val">{{ $total_records }}</td>
                <td class="kpi-val badge-norm">{{ $normal_count }}</td>
                <td class="kpi-val badge-anom">{{ $anomaly_count }}</td>
                <td class="kpi-val">{{ $anomaly_pct }}%</td>
                <td class="kpi-val">{{ $porco_count }}</td>
                <td class="kpi-val">{{ $experimental_count }}</td>
            </tr>
        </tbody>
    </table>

    <div class="notice-box">
        <strong>Distinción Metodológica y Origen de Datos:</strong>
        Los registros etiquetados como <em>EXPERIMENTAL (Kaggle / NASA / UCI)</em> corresponden a conjuntos de referencia empleados para validación algorítmica y <strong>no representan mediciones reales tomadas en el interior del Centro Minero Porco Illapa</strong>. La puntuación <code>decision_function</code> de Isolation Forest mide el grado relativo de aislamiento estadístico y no debe interpretarse como una probabilidad directa de derrumbe o accidente laboral.
    </div>

    @if(in_array($report_type, ['1', '3', 'A', 'C', 'H']))
        <div class="section-title">Comparativa de Sensores e Indicadores Frente a Umbrales de Referencia</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Código Sensor</th>
                    <th>Nombre</th>
                    <th>Tipo</th>
                    <th>Nivel / Galería</th>
                    <th>Lecturas</th>
                    <th>Mín / Prom / Máx</th>
                    <th>Ref. Máxima</th>
                </tr>
            </thead>
            <tbody>
                @forelse(array_slice($comparative['sensor_comparisons'] ?? [], 0, 18) as $sc)
                    <tr>
                        <td>{{ $sc['device_id'] }}</td>
                        <td>{{ $sc['nombre'] }}</td>
                        <td>{{ $sc['tipo'] }}</td>
                        <td>Nivel {{ $sc['nivel'] }} · {{ $sc['galeria'] }}</td>
                        <td>{{ $sc['readings_count'] }}</td>
                        <td>{{ $sc['min'] ?? '—' }} / {{ $sc['avg'] ?? '—' }} / {{ $sc['max'] ?? '—' }}</td>
                        <td>{{ $sc['ref_max'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Sin sensores registrados para el filtro seleccionado.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @if(in_array($report_type, ['1', '4', '5', '6', '7', '8', '9', 'A', 'D', 'E', 'G']))
        <div class="section-title">Evolución Temporal e Índice de Riesgo Operativo (0 - 100)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Período</th>
                    <th>Total</th>
                    <th>Normales</th>
                    <th>Anómalas</th>
                    <th>% Anomalías</th>
                    <th>Índice Riesgo</th>
                    <th>Nivel de Riesgo</th>
                    <th>Magnitud Visual</th>
                </tr>
            </thead>
            <tbody>
                @forelse(array_slice($temporal['timeline'] ?? [], 0, 15) as $tp)
                    <tr>
                        <td>{{ $tp['period'] }}</td>
                        <td>{{ $tp['total'] }}</td>
                        <td>{{ $tp['normals'] }}</td>
                        <td class="badge-anom">{{ $tp['anomalies'] }}</td>
                        <td>{{ $tp['anomaly_rate_pct'] }}%</td>
                        <td><strong>{{ $tp['risk_index'] }} / 100</strong></td>
                        <td>{{ $tp['risk_level'] }}</td>
                        <td style="width: 90px;">
                            <div class="bar-wrap"><div class="bar-fill" style="width: {{ min(100, $tp['risk_index']) }}%;"></div></div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8">Sin series temporales en el rango filtrado.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @if(in_array($report_type, ['10', 'F']) && !empty($benchmarks['benchmarks_by_source']))
        <div class="section-title">Evaluación Modular de Modelos de Machine Learning</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Fuente / Dataset</th>
                    <th>Modelo</th>
                    <th>Familia</th>
                    <th>Muestras</th>
                    <th>Tiempo (ms)</th>
                    <th>Anomalías</th>
                    <th>Precision / Recall / F1 / Accuracy</th>
                </tr>
            </thead>
            <tbody>
                @foreach(($benchmarks['benchmarks_by_source'] ?? []) as $srcKey => $bData)
                    @foreach(($bData['models'] ?? []) as $m)
                        <tr>
                            <td>{{ $source_labels[$srcKey] ?? $srcKey }}</td>
                            <td><strong>{{ $m['model_name'] }}</strong></td>
                            <td>{{ $m['family'] }}</td>
                            <td>{{ $m['samples_evaluated'] }}</td>
                            <td>{{ $m['execution_time_ms'] }} ms</td>
                            <td>{{ $m['anomaly_count'] ?? 'N/A' }}</td>
                            <td>
                                @if(!empty($m['supervised_metrics_available']))
                                    P: {{ $m['precision'] }} · R: {{ $m['recall'] }} · F1: {{ $m['f1_score'] }} · Acc: {{ $m['accuracy'] }}
                                @else
                                    No supervisado / Sin etiquetas de referencia
                                @endif
                            </td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="section-title">Detalle de Registros Analizados ({{ count($rows) }} mostrados)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Fecha</th>
                <th>Origen</th>
                <th>Fuente</th>
                <th>Galería / Área</th>
                <th>Clasificación</th>
                <th>Score</th>
                <th>Sistema Experto</th>
                <th>Variables Atípicas</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows->take(60) as $r)
                <tr>
                    <td>#{{ $r->id }}</td>
                    <td>{{ optional($r->analyzed_at)->format('d/m/Y H:i') }}</td>
                    <td>{{ $r->origin_scope === 'porco_sensors' ? 'REAL PORCO' : 'EXPERIMENTAL' }}</td>
                    <td>{{ $source_labels[$r->source_type] ?? $r->source_type }}</td>
                    <td>{{ $r->area->nombre ?? 'Externa / Global' }}</td>
                    <td class="{{ $r->ml_prediction === -1 ? 'badge-anom' : 'badge-norm' }}">
                        {{ $r->ml_prediction === -1 ? 'Anómala (-1)' : 'Normal (1)' }}
                    </td>
                    <td>{{ number_format((float) $r->anomaly_score, 4) }}</td>
                    <td>{{ $r->expert_status ?? 'NO_EVALUADO' }}</td>
                    <td>{{ !empty($r->contributing_variables) ? implode(', ', (array) $r->contributing_variables) : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="9">No existen registros para los filtros seleccionados.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Conclusiones, Interpretación Técnica, Recomendaciones y Limitaciones</div>
    @if(!empty($conclusions))
        <p><strong>Conclusiones del Análisis:</strong></p>
        <ul>
            @foreach($conclusions as $conc)
                <li>{{ $conc }}</li>
            @endforeach
        </ul>
    @endif
    <p><strong>Recomendaciones y Limitaciones:</strong></p>
    <ul>
        @foreach($recommendations as $rec)
            <li>{{ $rec }}</li>
        @endforeach
        <li><strong>Observaciones y Limitaciones:</strong> El modelo Isolation Forest identifica patrones estadísticamente aislados respecto al histórico de entrenamiento; toda anomalía debe validarse con el Sistema Experto determinístico y verificación instrumental en terreno antes de declarar emergencia.</li>
    </ul>
</body>
</html>
