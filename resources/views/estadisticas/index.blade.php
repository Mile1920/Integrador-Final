@extends('layouts.app')
@section('title', 'Estadísticas del Sistema')
@section('content')

<style>
.chart-card { min-height: 400px; }
.chart-card .card-body { position: relative; padding: 15px; }
.chart-container { position: relative; height: 300px; width: 100%; }
.chart-fallback { display: none; text-align: center; padding: 40px 20px; color: #999; }
.stat-value { font-size: 2rem; font-weight: 700; line-height: 1.2; }
.stat-label { font-size: 0.85rem; opacity: 0.8; text-transform: uppercase; letter-spacing: 0.05em; }
.mini-card { padding: 1.25rem; border-radius: 12px; transition: transform 0.2s; }
.mini-card:hover { transform: translateY(-3px); }
.mini-card .icon-circle { width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; }
</style>

<div class="row mb-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header card-header-primary d-flex align-items-center justify-content-between">
                <div>
                    <h4 class="card-title mb-0"><i class="material-icons" style="vertical-align: middle;">bar_chart</i> Estadísticas del Sistema</h4>
                    <p class="card-category mb-0">Datos agregados y tendencias — {{ now()->format('d/m/Y H:i') }}</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('estadisticas.pdf') }}" class="btn btn-outline-light btn-sm">
                        <i class="material-icons" style="vertical-align: middle; font-size: 1rem;">picture_as_pdf</i> PDF
                    </a>
                    <button class="btn btn-outline-light btn-sm" onclick="location.reload()">
                        <i class="material-icons" style="vertical-align: middle; font-size: 1rem;">refresh</i> Actualizar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filtro por fechas -->
<div class="row mb-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-body">
                <form method="GET" class="row align-items-end" style="row-gap: 12px;">
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label class="form-label">Desde</label>
                        <input type="date" name="desde" class="form-control" value="{{ request('desde', today()->subDays(30)->format('Y-m-d')) }}">
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <label class="form-label">Hasta</label>
                        <input type="date" name="hasta" class="form-control" value="{{ request('hasta', today()->format('Y-m-d')) }}">
                    </div>
                    <div class="col-12 col-sm-8 col-lg-4 d-flex flex-wrap align-items-center" style="gap: 8px;">
                        <button type="submit" class="btn btn-primary flex-fill m-0">
                            <i class="material-icons" style="vertical-align: middle; font-size: 1rem;">filter_list</i> Filtrar
                        </button>
                        <a href="{{ route('estadisticas.index') }}" class="btn btn-secondary flex-fill m-0">
                            <i class="material-icons" style="vertical-align: middle; font-size: 1rem;">clear</i> Limpiar
                        </a>
                    </div>
                    <div class="col-12 col-sm-4 col-lg-2 text-lg-end">
                        <small class="text-muted d-block">
                            Período: {{ request('desde', today()->subDays(30)->format('d/m/Y')) }} — {{ request('hasta', today()->format('d/m/Y')) }}
                        </small>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-xl-3 col-lg-6 col-md-6 mb-3">
        <div class="mini-card" style="background: linear-gradient(135deg, var(--porco-wine), var(--porco-raspberry)); color: #fff;">
            <div class="d-flex align-items-center">
                <div class="icon-circle me-3" style="background: rgba(255,255,255,0.2);">
                    <i class="material-icons">people</i>
                </div>
                <div>
                    <div class="stat-value">{{ $totalTrabajadores }}</div>
                    <div class="stat-label">Trabajadores Activos</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-6 col-md-6 mb-3">
        <div class="mini-card" style="background: linear-gradient(135deg, var(--porco-wine), var(--porco-raspberry)); color: #fff;">
            <div class="d-flex align-items-center">
                <div class="icon-circle me-3" style="background: rgba(255,255,255,0.2);">
                    <i class="material-icons">login</i>
                </div>
                <div>
                    <div class="stat-value">{{ $ingresosHoy }}</div>
                    <div class="stat-label">Ingresos Hoy</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-6 col-md-6 mb-3">
        <div class="mini-card" style="background: linear-gradient(135deg, var(--porco-wine), var(--porco-raspberry)); color: #fff;">
            <div class="d-flex align-items-center">
                <div class="icon-circle me-3" style="background: rgba(255,255,255,0.2);">
                    <i class="material-icons">logout</i>
                </div>
                <div>
                    <div class="stat-value">{{ $salidasHoy }}</div>
                    <div class="stat-label">Salidas Hoy</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-6 col-md-6 mb-3">
        <div class="mini-card" style="background: linear-gradient(135deg, var(--porco-wine), var(--porco-raspberry)); color: #fff;">
            <div class="d-flex align-items-center">
                <div class="icon-circle me-3" style="background: rgba(255,255,255,0.2);">
                    <i class="material-icons">warning</i>
                </div>
                <div>
                    <div class="stat-value">{{ $incidentesAbiertos }}</div>
                    <div class="stat-label">Incidentes Abiertos</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-6 col-md-6 mb-3">
        <div class="mini-card" style="background: linear-gradient(135deg, var(--porco-wine), var(--porco-raspberry)); color: #fff;">
            <div class="d-flex align-items-center">
                <div class="icon-circle me-3" style="background: rgba(255,255,255,0.2);">
                    <i class="material-icons">notifications_active</i>
                </div>
                <div>
                    <div class="stat-value">{{ $alertasPeriodo }}</div>
                    <div class="stat-label">Alertas Generadas</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabla de datos del período -->
@if(isset($dataTable) && ($dataTable instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator ? ($dataTable->total() > 0 || request()->filled('table_q')) : count($dataTable) > 0))
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                <h5 class="mb-0"><i class="material-icons" style="vertical-align: middle;">table_chart</i> Todos los registros del período</h5>
                <form method="GET" action="{{ route('estadisticas.index') }}" class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                    @if(request()->filled('desde'))<input type="hidden" name="desde" value="{{ request('desde') }}">@endif
                    @if(request()->filled('hasta'))<input type="hidden" name="hasta" value="{{ request('hasta') }}">@endif
                    <input type="hidden" name="table_per_page" value="{{ request('table_per_page', 10) }}">
                    <input type="text" name="table_q" value="{{ request('table_q') }}" class="form-control form-control-sm" placeholder="Buscar por nombre, CI, tipo..." style="width:230px;">
                    <button type="submit" class="btn btn-primary btn-sm m-0"><i class="fas fa-search"></i></button>
                    @if(request()->filled('table_q'))
                        <a href="{{ route('estadisticas.index', request()->only(['desde', 'hasta'])) }}" class="btn btn-secondary btn-sm m-0"><i class="fas fa-times"></i></a>
                    @endif
                </form>
            </div>
            <div class="card-body">
                @if($dataTable instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                    <x-table-toolbar
                        :paginator="$dataTable"
                        :sort-options="['fecha' => 'Fecha/Hora', 'tipo' => 'Tipo', 'nombre' => 'Nombre', 'ap_paterno' => 'Apellido Paterno', 'ap_materno' => 'Apellido Materno', 'ci' => 'CI', 'estado' => 'Estado']"
                        :current-sort="$tableSort['key'] ?? 'fecha'"
                        :current-dir="$tableSort['dir'] ?? 'desc'"
                        default-sort="fecha"
                        default-dir="desc"
                        per-page-param="table_per_page"
                        page-param="table_page"
                        sort-param="table_sort"
                        dir-param="table_dir"
                        label="registros"
                    />
                @endif
                <div class="table-responsive">
                    <table class="table table-sm table-hover table-striped" id="dataTable">
                        <thead class="table-dark">
                            <tr>
                                <x-sortable-th column="fecha" label="Fecha/Hora" :current-sort="$tableSort['key'] ?? 'fecha'" :current-dir="$tableSort['dir'] ?? 'desc'" sort-param="table_sort" dir-param="table_dir" page-param="table_page" />
                                <x-sortable-th column="tipo" label="Tipo" :current-sort="$tableSort['key'] ?? 'fecha'" :current-dir="$tableSort['dir'] ?? 'desc'" sort-param="table_sort" dir-param="table_dir" page-param="table_page" />
                                <th>Descripción</th>
                                <x-sortable-th column="nombre" label="Nombre" :current-sort="$tableSort['key'] ?? 'fecha'" :current-dir="$tableSort['dir'] ?? 'desc'" sort-param="table_sort" dir-param="table_dir" page-param="table_page" />
                                <x-sortable-th column="ap_paterno" label="Apellido Paterno" :current-sort="$tableSort['key'] ?? 'fecha'" :current-dir="$tableSort['dir'] ?? 'desc'" sort-param="table_sort" dir-param="table_dir" page-param="table_page" />
                                <x-sortable-th column="ap_materno" label="Apellido Materno" :current-sort="$tableSort['key'] ?? 'fecha'" :current-dir="$tableSort['dir'] ?? 'desc'" sort-param="table_sort" dir-param="table_dir" page-param="table_page" />
                                <x-sortable-th column="ci" label="CI" :current-sort="$tableSort['key'] ?? 'fecha'" :current-dir="$tableSort['dir'] ?? 'desc'" sort-param="table_sort" dir-param="table_dir" page-param="table_page" />
                                <x-sortable-th column="estado" label="Estado" :current-sort="$tableSort['key'] ?? 'fecha'" :current-dir="$tableSort['dir'] ?? 'desc'" sort-param="table_sort" dir-param="table_dir" page-param="table_page" />
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($dataTable as $row)
                            <tr>
                                <td>{{ $row['fecha'] ?? '-' }}</td>
                                <td><span class="badge badge-{{ $row['tipo_badge'] ?? 'secondary' }}">{{ $row['tipo'] ?? '-' }}</span></td>
                                <td>{{ $row['descripcion'] ?? '-' }}</td>
                                <td>{{ $row['nombre'] ?? '-' }}</td>
                                <td>{{ $row['ap_paterno'] ?? '-' }}</td>
                                <td>{{ $row['ap_materno'] ?? '-' }}</td>
                                <td>{{ $row['ci'] ?? '-' }}</td>
                                <td>{{ $row['estado'] ?? '-' }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="8" class="text-center py-4">No se encontraron registros</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($dataTable instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
                    <x-table-pagination :paginator="$dataTable" label="registros" />
                @endif
            </div>
        </div>
    </div>
</div>
@endif

<?php
// Pre-process data for charts
$turnosLabels = $turnos->keys()->map(function($v) { return ucfirst($v); })->values();
$turnosData = $turnos->values();
$areasLabels = $trabajadoresPorArea->pluck('label');
$areasData = $trabajadoresPorArea->pluck('value');
$horasLabels = $horasPico->keys()->map(function($v) { return sprintf('%02d:00', $v); })->values();
$horasData = $horasPico->values();
$gravedadLabels = $incidentesPorGravedad->keys()->map(function($v) { return ucfirst($v); })->values();
$gravedadData = $incidentesPorGravedad->values();
?>

<div class="row">
    <div class="col-lg-8 mb-4">
        <div class="card chart-card">
            <div class="card-header">
                <h4 class="card-title"><i class="material-icons" style="vertical-align: middle;">trending_up</i> Ingresos/Salidas {{ request('desde') ? '— ' . request('desde') . ' a ' . request('hasta', date('Y-m-d')) : '— Últimos 7 Días' }}</h4>
            </div>
            <div class="card-body">
                <div class="chart-container"><canvas id="chart7d" style="height:300px;"></canvas></div>
                <div class="chart-fallback" id="fallback7d">Gráfico no disponible</div>
            </div>
        </div>
    </div>
    <div class="col-lg-4 mb-4">
        <div class="card chart-card">
            <div class="card-header">
                <h4 class="card-title"><i class="material-icons" style="vertical-align: middle;">pie_chart</i> Trabajadores por Turno</h4>
            </div>
            <div class="card-body">
                <div class="chart-container"><canvas id="chartTurnos" style="height:300px;"></canvas></div>
                <div class="chart-fallback" id="fallbackTurnos">Gráfico no disponible</div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card chart-card">
            <div class="card-header">
                <h4 class="card-title"><i class="material-icons" style="vertical-align: middle;">assessment</i> Trabajadores por Área</h4>
            </div>
            <div class="card-body">
                <div class="chart-container"><canvas id="chartAreas" style="height:300px;"></canvas></div>
                <div class="chart-fallback" id="fallbackAreas">Gráfico no disponible</div>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="card chart-card">
            <div class="card-header">
                <h4 class="card-title"><i class="material-icons" style="vertical-align: middle;">access_time</i> Ingresos por Hora {{ request('desde') ? '— ' . request('desde') . ' a ' . request('hasta', date('Y-m-d')) : '— Hoy' }}</h4>
            </div>
            <div class="card-body">
                <div class="chart-container"><canvas id="chartHoras" style="height:300px;"></canvas></div>
                <div class="chart-fallback" id="fallbackHoras">Gráfico no disponible</div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card chart-card">
            <div class="card-header">
                <h4 class="card-title"><i class="material-icons" style="vertical-align: middle;">error</i> Incidentes por Gravedad</h4>
            </div>
            <div class="card-body">
                <div class="chart-container"><canvas id="chartGravedad" style="height:300px;"></canvas></div>
                <div class="chart-fallback" id="fallbackGravedad">Gráfico no disponible</div>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="card chart-card">
            <div class="card-header">
                <h4 class="card-title"><i class="material-icons" style="vertical-align: middle;">date_range</i> Incidentes {{ request('desde') ? '— ' . request('desde') . ' a ' . request('hasta', date('Y-m-d')) : '— Últimos 6 Meses' }}</h4>
            </div>
            <div class="card-body">
                <div class="chart-container"><canvas id="chartIncMes" style="height:300px;"></canvas></div>
                <div class="chart-fallback" id="fallbackIncMes">Gráfico no disponible</div>
            </div>
        </div>
    </div>
</div>

<!-- Alertas section -->
<div class="row">
    <div class="col-lg-6 mb-4">
        <div class="card chart-card">
            <div class="card-header">
                <h4 class="card-title"><i class="material-icons" style="vertical-align: middle;">notifications_active</i> Alertas por Tipo</h4>
            </div>
            <div class="card-body">
                <div class="row text-center mb-3">
                    <div class="col-6">
                        <h1 class="text-danger font-weight-bold" style="font-size: 2.5rem;">{{ $alertasPeriodo }}</h1>
                        <small class="text-muted">Alertas totales</small>
                    </div>
                    <div class="col-6">
                        <h1 class="text-danger font-weight-bold" style="font-size: 2.5rem;">{{ $alertasCriticas }}</h1>
                        <small class="text-muted">Alertas críticas</small>
                    </div>
                </div>
                <div class="chart-container"><canvas id="chartAlertasTipo" style="height:250px;"></canvas></div>
                <div class="chart-fallback" id="fallbackAlertasTipo">Gráfico no disponible</div>
            </div>
        </div>
    </div>
    <div class="col-lg-6 mb-4">
        <div class="card chart-card">
            <div class="card-header">
                <h4 class="card-title"><i class="material-icons" style="vertical-align: middle;">warning</i> Últimas Alertas</h4>
            </div>
            <div class="card-body" style="max-height: 350px; overflow-y: auto;">
                @php
                    $ultimasAlertas = \App\Models\Alerta::orderBy('fecha_alerta', 'desc')->limit(10)->get();
                @endphp
                @forelse($ultimasAlertas as $alerta)
                    <div class="d-flex align-items-start mb-2 p-2 rounded" style="background: rgba(255,0,0,0.08); border-left: 4px solid {{ $alerta->nivel === 'critico' ? 'var(--porco-critical)' : ($alerta->nivel === 'alto' ? 'var(--porco-warning)' : 'var(--porco-info)') }};">
                        <i class="material-icons mr-2" style="color: {{ $alerta->nivel === 'critico' ? 'var(--porco-critical)' : 'var(--porco-warning)' }};">{{ $alerta->nivel === 'critico' ? 'warning' : 'info' }}</i>
                        <div class="flex-grow-1">
                            <small class="font-weight-bold">{{ $alerta->origen }}</small><br>
                            <small>{{ Str::limit($alerta->mensaje, 60) }}</small>
                            <br><small class="text-muted">{{ $alerta->fecha_alerta->format('d/m H:i') }}</small>
                        </div>
                        <span class="badge badge-{{ $alerta->nivel === 'critico' ? 'danger' : ($alerta->nivel === 'alto' ? 'warning' : 'info') }} badge-pill">{{ $alerta->nivel }}</span>
                    </div>
                @empty
                    <p class="text-muted text-center">No hay alertas registradas</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    function loadChartJS(callback) {
        if (typeof Chart !== 'undefined') { callback(); return; }
        var s = document.createElement('script');
        s.src = 'https://cdn.jsdelivr.net/npm/chart.js';
        s.onload = callback;
        s.onerror = function() {
            document.querySelectorAll('.chart-container').forEach(function(el) { el.style.display = 'none'; });
            document.querySelectorAll('.chart-fallback').forEach(function(el) { el.style.display = 'block'; });
        };
        document.head.appendChild(s);
    }

    window._estadisticasCharts = [];

    window.renderEstadisticasCharts = function() {
        if (typeof Chart === 'undefined') return;

        if (Array.isArray(window._estadisticasCharts)) {
            window._estadisticasCharts.forEach(function(ch) {
                try { if (ch) ch.destroy(); } catch (e) {}
            });
            window._estadisticasCharts = [];
        }

        var isLight = (document.documentElement.getAttribute('data-theme') === 'light')
            || (document.body && document.body.classList.contains('light-edition'));
        window._lastEstadisticasTheme = isLight ? 'light' : 'dark';

        var textColor = isLight ? '#0B1220' : '#FFFFFF';
        var gridColor = isLight ? 'rgba(11, 18, 32, 0.15)' : 'rgba(230, 237, 247, 0.20)';

        if (Chart.defaults) {
            Chart.defaults.color = textColor;
            Chart.defaults.borderColor = gridColor;
        }

        var cssColor = function (token, fallback) {
            var target = document.body || document.documentElement;
            var val = getComputedStyle(target).getPropertyValue(token).trim() || getComputedStyle(document.documentElement).getPropertyValue(token).trim();
            return val || fallback;
        };

        var wineColor = isLight ? '#651D3A' : '#8A2552';
        var raspberryColor = '#C4305A';
        var blueColor = '#3B82F6';
        var goldColor = '#E8A92A';
        var criticalColor = '#EF4444';
        var warningColor = '#F59E0B';
        var infoColor = '#22D3EE';
        var normalColor = '#22C55E';

        var makeScales = function() {
            return {
                x: { ticks: { color: textColor, font: { size: 12, weight: '600' } }, grid: { color: gridColor } },
                y: { ticks: { color: textColor, font: { size: 12, weight: '600' } }, grid: { color: gridColor } }
            };
        };

        var makeLegend = function(pos) {
            return {
                position: pos || 'top',
                labels: { color: textColor, font: { size: 12, weight: '600' } }
            };
        };

        try {
            window._estadisticasCharts.push(new Chart(document.getElementById('chart7d'), {
                type: 'bar',
                data: {
                    labels: @json($labels7d),
                    datasets: [
                        { label: 'Ingresos', data: @json($ingresos7d), backgroundColor: raspberryColor, borderRadius: 6 },
                        { label: 'Salidas', data: @json($salidas7d), backgroundColor: blueColor, borderRadius: 6 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: makeScales(),
                    plugins: { legend: makeLegend('top') }
                }
            }));
        } catch(e) { document.getElementById('fallback7d').style.display = 'block'; }

        try {
            window._estadisticasCharts.push(new Chart(document.getElementById('chartTurnos'), {
                type: 'doughnut',
                data: {
                    labels: @json($turnosLabels),
                    datasets: [{ data: @json($turnosData), backgroundColor: [wineColor, raspberryColor, goldColor], borderWidth: 0 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: makeLegend('bottom') }
                }
            }));
        } catch(e) { document.getElementById('fallbackTurnos').style.display = 'block'; }

        try {
            window._estadisticasCharts.push(new Chart(document.getElementById('chartAreas'), {
                type: 'bar',
                data: {
                    labels: @json($areasLabels),
                    datasets: [{ label: 'Trabajadores', data: @json($areasData), backgroundColor: raspberryColor, borderRadius: 6 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    scales: makeScales(),
                    plugins: { legend: { display: false } }
                }
            }));
        } catch(e) { document.getElementById('fallbackAreas').style.display = 'block'; }

        try {
            window._estadisticasCharts.push(new Chart(document.getElementById('chartHoras'), {
                type: 'line',
                data: {
                    labels: @json($horasLabels),
                    datasets: [{ label: 'Ingresos', data: @json($horasData), borderColor: raspberryColor, backgroundColor: 'rgba(196,48,90,0.20)', fill: true, tension: 0.4, pointRadius: 4 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: makeScales(),
                    plugins: { legend: { display: false } }
                }
            }));
        } catch(e) { document.getElementById('fallbackHoras').style.display = 'block'; }

        try {
            window._estadisticasCharts.push(new Chart(document.getElementById('chartGravedad'), {
                type: 'doughnut',
                data: {
                    labels: @json($gravedadLabels),
                    datasets: [{ data: @json($gravedadData), backgroundColor: [warningColor, raspberryColor, blueColor, criticalColor], borderWidth: 0 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: makeLegend('bottom') }
                }
            }));
        } catch(e) { document.getElementById('fallbackGravedad').style.display = 'block'; }

        try {
            window._estadisticasCharts.push(new Chart(document.getElementById('chartIncMes'), {
                type: 'line',
                data: {
                    labels: @json($labels6m),
                    datasets: [{ label: 'Incidentes', data: @json($incidentes6m), borderColor: raspberryColor, backgroundColor: 'rgba(196,48,90,0.18)', fill: true, tension: 0.4, pointRadius: 4 }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: makeScales(),
                    plugins: { legend: { display: false } }
                }
            }));
        } catch(e) { document.getElementById('fallbackIncMes').style.display = 'block'; }

        try {
            var alertasLabels = @json($alertasPorTipo->keys());
            var alertasData = @json($alertasPorTipo->values());
            if (alertasLabels.length > 0) {
                window._estadisticasCharts.push(new Chart(document.getElementById('chartAlertasTipo'), {
                    type: 'doughnut',
                    data: {
                        labels: alertasLabels,
                        datasets: [{ data: alertasData, backgroundColor: [criticalColor, warningColor, infoColor, normalColor, blueColor], borderWidth: 0 }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: makeLegend('bottom') }
                    }
                }));
            } else {
                document.getElementById('fallbackAlertasTipo').style.display = 'block';
                document.getElementById('fallbackAlertasTipo').textContent = 'Sin datos de alertas';
            }
        } catch(e) { document.getElementById('fallbackAlertasTipo').style.display = 'block'; }
    };

    loadChartJS(function() {
        window.renderEstadisticasCharts();

        var checkThemeChange = function() {
            var nowLight = (document.documentElement.getAttribute('data-theme') === 'light')
                || (document.body && document.body.classList.contains('light-edition'));
            var nextTheme = nowLight ? 'light' : 'dark';
            if (window._lastEstadisticasTheme !== nextTheme) {
                window.renderEstadisticasCharts();
            }
        };

        if (typeof MutationObserver !== 'undefined') {
            var obs = new MutationObserver(checkThemeChange);
            obs.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme', 'class'] });
            if (document.body) {
                obs.observe(document.body, { attributes: true, attributeFilter: ['class', 'data-bs-theme'] });
            }
        }
    });
});

// Tabla de datos: búsqueda en tabla
var searchInput = document.getElementById('searchTable');
if (searchInput) {
    searchInput.addEventListener('keyup', function() {
        var q = this.value.toLowerCase();
        document.querySelectorAll('#dataTable tbody tr').forEach(function(row) {
            row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
    });
}
</script>
@endpush
@endsection
