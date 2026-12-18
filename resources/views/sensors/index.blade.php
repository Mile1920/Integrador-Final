@extends('layouts.app')
@section('title', 'Sensores - Datos')

@section('content')
<style>
@keyframes esp32Highlight {
    0% { background-color: rgba(46, 204, 113, 0.28); }
    100% { background-color: transparent; }
}
.esp32-row-new {
    animation: esp32Highlight 2.2s ease-out;
}
.esp32-sync-dot {
    width: 8px; height: 8px; border-radius: 50%; display: inline-block; margin-right: 6px;
}
</style>
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap: 10px;">
        <div>
            <h2>Datos de Sensores</h2>
            <p class="text-muted mb-0">Lecturas registradas en el sistema</p>
        </div>
        <div>
            <a href="{{ route('dashboard') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-arrow-left"></i> Volver al Dashboard
            </a>
            <a href="{{ route('sensors.devices.index') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-cogs"></i> Dispositivos
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('sensors.index') }}" class="row mb-3 align-items-end" style="row-gap: 10px;">
        <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
        <div class="col-12 col-md-6">
            <label class="form-label">Buscar lectura</label>
            <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por Device ID o tipo de sensor...">
        </div>
        <div class="col-12 col-md-6 d-flex align-items-center flex-wrap" style="gap: 8px;">
            <button type="submit" class="btn btn-primary m-0"><i class="fas fa-search"></i> Buscar</button>
            <a href="{{ route('sensors.index') }}" class="btn btn-secondary m-0"><i class="fas fa-times"></i> Limpiar</a>
        </div>
    </form>

    @php
        $sortOptions = [
            'created_at' => 'Fecha de registro',
            'recibido_en' => 'Fecha recepción',
            'id' => 'ID',
            'device_id' => 'Device ID',
            'tipo' => 'Tipo',
        ];
    @endphp
    <x-table-toolbar
        :paginator="$datos"
        :sort-options="$sortOptions"
        :current-sort="$sort['key']"
        :current-dir="$sort['dir']"
        default-sort="created_at"
        default-dir="desc"
        label="lecturas"
    />

    @if($datos->isEmpty())
        <div class="alert alert-info">No hay datos recientes de sensores.</div>
    @else
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <x-sortable-th column="id" label="ID" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <x-sortable-th column="device_id" label="Device" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <x-sortable-th column="tipo" label="Tipo" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <th>Payload</th>
                        <x-sortable-th column="created_at" label="Timestamp" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                    </tr>
                </thead>
                <tbody id="datosTableBody">
                    @foreach($datos as $d)
                    <tr data-record-id="{{ $d->id }}">
                        <td>{{ $d->id }}</td>
                        <td>{{ $d->device_id }}</td>
                        <td>{{ $d->tipo }}</td>
                        <td><pre class="sensor-payload">{{ json_encode($d->payload, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></td>
                        <td>{{ $d->created_at }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            <x-table-pagination :paginator="$datos" label="lecturas" />
        </div>
    @endif

    <a href="{{ route('business.flow') }}" class="btn btn-secondary">Volver a Módulos</a>
</div>

<!-- Tabla de lecturas ESP32 -->
<div class="container mt-4">
    <div class="card">
        <div class="card-header card-header-info d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
            <div>
                <h5 class="card-title mb-0">
                    <i class="fas fa-table"></i> Últimas lecturas de sensores ESP32
                </h5>
                <small class="text-white-50">
                    <span class="esp32-sync-dot bg-success" id="liveSyncDot"></span>
                    <span id="liveSyncLabel">Polling automático cada 2s</span> · Última sync: <span id="liveSyncTime">-</span>
                </small>
            </div>
            <small class="text-white-50"><span id="liveTotalBadge">{{ $esp32Lecturas->total() }}</span> registros</small>
        </div>
        <div class="card-body">
            {{-- Indicadores en vivo --}}
            <div class="row mb-3">
                <div class="col-md-2 col-6 mb-2">
                    <div class="p-2 border rounded bg-light h-100">
                        <small class="text-muted d-block">Total registros</small>
                        <strong class="h5 mb-0" id="liveTotalRegistros">{{ $esp32Lecturas->total() }}</strong>
                    </div>
                </div>
                <div class="col-md-2 col-6 mb-2">
                    <div class="p-2 border rounded bg-light h-100">
                        <small class="text-muted d-block">Último MQ-7 (CO)</small>
                        <strong class="h5 mb-0" id="liveLastMq7">{{ isset($esp32Lecturas[0]->payload['mq7_co']) ? $esp32Lecturas[0]->payload['mq7_co'] . ' ADC' : '- ADC' }}</strong>
                    </div>
                </div>
                <div class="col-md-2 col-6 mb-2">
                    <div class="p-2 border rounded bg-light h-100">
                        <small class="text-muted d-block">Último MQ-135</small>
                        <strong class="h5 mb-0" id="liveLastMq135">{{ isset($esp32Lecturas[0]->payload['mq135_aire']) ? $esp32Lecturas[0]->payload['mq135_aire'] . ' ADC' : '- ADC' }}</strong>
                    </div>
                </div>
                <div class="col-md-2 col-6 mb-2">
                    <div class="p-2 border rounded bg-light h-100">
                        <small class="text-muted d-block">Alertas activas</small>
                        <strong class="h5 mb-0" id="liveAlertasActivas">0</strong>
                    </div>
                </div>
                <div class="col-md-4 col-12 mb-2">
                    <div class="p-2 border rounded bg-light h-100">
                        <small class="text-muted d-block">Última comunicación</small>
                        <strong class="d-block" id="liveLastComm">{{ isset($esp32Lecturas[0]) ? $esp32Lecturas[0]->created_at->format('d/m/Y H:i:s') : 'Sin datos' }}</strong>
                    </div>
                </div>
            </div>

            {{-- Tarjeta MPU-6050 y SW-1801P --}}
            @include('partials.esp32-mpu-vibration-card')

            {{-- Gráficas independientes en vivo (ADC) --}}
            @include('partials.esp32-dual-charts')

            <form method="GET" action="{{ url()->current() }}" class="row g-2 align-items-end mb-3">
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Dispositivo</label>
                    <select name="esp32_device" class="form-control form-control-sm">
                        <option value="esp32_gases_01" {{ request('esp32_device', 'esp32_gases_01') === 'esp32_gases_01' ? 'selected' : '' }}>esp32_gases_01 (Gases + MPU + SW)</option>
                        <option value="esp32_signos_01" {{ request('esp32_device') === 'esp32_signos_01' ? 'selected' : '' }}>esp32_signos_01 (Signos Vitales)</option>
                        <option value="all" {{ request('esp32_device') === 'all' ? 'selected' : '' }}>Todos los ESP32</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Desde (fecha y hora)</label>
                    <input type="datetime-local" name="fecha_desde" value="{{ request('fecha_desde') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Hasta (fecha y hora)</label>
                    <input type="datetime-local" name="fecha_hasta" value="{{ request('fecha_hasta') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3 d-flex" style="gap: 8px;">
                    <button type="submit" class="btn btn-sm btn-primary">Filtrar historial</button>
                    <a href="{{ url()->current() }}" class="btn btn-sm btn-outline-secondary">Limpiar</a>
                </div>
            </form>

            <x-table-toolbar
                :paginator="$esp32Lecturas"
                per-page-param="esp32_per_page"
                page-param="esp32_page"
                sort-param="esp32_sort"
                dir-param="esp32_dir"
                label="lecturas ESP32"
            />
            <div class="table-responsive">
                <table class="table table-sm table-hover table-striped">
                    <thead class="table-info">
                        <tr>
                            <x-sortable-th column="created_at" label="Fecha / Hora" :current-sort="$esp32Sort['key']" :current-dir="$esp32Sort['dir']" sort-param="esp32_sort" dir-param="esp32_dir" page-param="esp32_page" />
                            <th>MQ-7 (CO)</th>
                            <th>MQ-135 (Aire)</th>
                            <th>MPU-6050 (Acel / Giro)</th>
                            <th>Vibración (SW-1801P)</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody id="esp32TableBody">
                        @forelse($esp32Lecturas ?? [] as $lectura)
                        @php
                            $pl = is_array($lectura->payload) ? $lectura->payload : [];
                            $vib = (bool) ($lectura->vibracion_detectada ?? ($pl['vibracion_detectada'] ?? false));
                            $alGas = (bool) ($lectura->alerta_gases ?? ($pl['alerta_gases'] ?? ($pl['alerta'] ?? false)));
                            $tipoAl = ($alGas && $vib) ? 'alerta_combinada' : ($alGas ? 'alerta_gases' : ($vib ? 'alerta_vibracion' : 'normal'));
                            $mpuOk = $lectura->mpu6050_disponible ?? (array_key_exists('mpu6050_disponible', $pl) ? (bool) $pl['mpu6050_disponible'] : null);
                            $axVal = $lectura->aceleracion_x_g ?? ($pl['aceleracion_x_g'] ?? null);
                            $ayVal = $lectura->aceleracion_y_g ?? ($pl['aceleracion_y_g'] ?? null);
                            $azVal = $lectura->aceleracion_z_g ?? ($pl['aceleracion_z_g'] ?? null);
                            $gxVal = $lectura->giroscopio_x_dps ?? ($pl['giroscopio_x_dps'] ?? null);
                            $gyVal = $lectura->giroscopio_y_dps ?? ($pl['giroscopio_y_dps'] ?? null);
                            $gzVal = $lectura->giroscopio_z_dps ?? ($pl['giroscopio_z_dps'] ?? null);
                        @endphp
                        <tr data-esp32-id="{{ $lectura->id }}" class="{{ $tipoAl !== 'normal' ? 'table-danger' : '' }}">
                            <td class="text-primary">{{ ($lectura->recibido_en ?? $lectura->created_at)->format('d/m H:i:s') }}</td>
                            <td>
                                @if(is_array($lectura->payload))
                                    <span class="badge {{ ($lectura->payload['mq7_co'] ?? 0) > 2200 ? 'badge-danger' : 'badge-secondary' }}">
                                        {{ $lectura->payload['mq7_co'] ?? '?' }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if(is_array($lectura->payload))
                                    <span class="badge {{ ($lectura->payload['mq135_aire'] ?? 0) > 2850 ? 'badge-danger' : 'badge-secondary' }}">
                                        {{ $lectura->payload['mq135_aire'] ?? '?' }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="small font-monospace">
                                @if($mpuOk === true && $axVal !== null)
                                    <div>A(g): {{ number_format((float)$axVal, 2) }}, {{ number_format((float)$ayVal, 2) }}, {{ number_format((float)$azVal, 2) }}</div>
                                    <div class="text-muted">G(°/s): {{ number_format((float)$gxVal, 2) }}, {{ number_format((float)$gyVal, 2) }}, {{ number_format((float)$gzVal, 2) }}</div>
                                @elseif($mpuOk === false)
                                    <span class="badge badge-warning">MPU no disponible</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if($vib)
                                    <span class="badge badge-warning">Vibración detectada</span>
                                @else
                                    <span class="badge badge-secondary">Sin vibración</span>
                                @endif
                            </td>
                            <td>
                                @if($tipoAl === 'alerta_combinada')
                                    <span class="badge badge-danger">Alerta combinada</span>
                                @elseif($tipoAl === 'alerta_gases')
                                    <span class="badge badge-warning">Alerta de gases</span>
                                @elseif($tipoAl === 'alerta_vibracion')
                                    <span class="badge badge-info">Alerta de vibración</span>
                                @else
                                    <span class="badge badge-success">Normal</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">
                                <i class="fas fa-info-circle"></i> No hay lecturas aún. Conectá el ESP32 para ver datos.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-table-pagination :paginator="$esp32Lecturas" label="lecturas ESP32" />
        </div>
    </div>
</div>

<!-- ESP32 N.º 2: Signos Vitales -->
<div class="container mt-4">
    @include('partials.esp32-vital-signs-card')
</div>

<!-- ESP32 Config -->
<div class="container mt-4">
    <div class="card">
        <div class="card-header card-header-primary d-flex align-items-center justify-content-between">
            <h5 class="card-title mb-0">
                <i class="fas fa-microchip"></i> ESP32 — Configuración y Estado
            </h5>
            <div class="d-flex gap-2">
                <button class="btn btn-success btn-sm" onclick="conectarEsp32()">
                    <i class="fas fa-plug"></i> Conectar
                </button>
                <button class="btn btn-danger btn-sm" onclick="desconectarEsp32()">
                    <i class="fas fa-power-off"></i> Desconectar
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-5">
                    <label class="form-label">Dirección IP</label>
                    <input type="text" id="esp32Ip" class="form-control" value="{{ $esp32Ip ?? config('esp32.ip', env('ESP32_IP', '192.168.1.205')) }}" placeholder="192.168.1.205">
                </div>
                <div class="col-md-5">
                    <label class="form-label">Dirección MAC</label>
                    <input type="text" id="esp32Mac" class="form-control" value="{{ $esp32Mac ?? config('esp32.mac', '00:4B:12:35:3E:00') }}" placeholder="00:4B:12:35:3E:00" readonly>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary w-100" onclick="saveEsp32Config()">
                        <i class="fas fa-save"></i> Guardar
                    </button>
                </div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-6">
                    <div id="esp32Status" class="p-3 bg-light rounded text-center">
                        <h6>Estado</h6>
                        <div id="esp32StatusText" class="text-muted">
                            <i class="fas fa-circle-notch fa-spin"></i> Verificando...
                        </div>
                        <small id="esp32Latency" class="text-muted"></small>
                    </div>
                </div>
                <div class="col-md-6">
                    <h6>Últimas Lecturas</h6>
                    <div id="esp32Lecturas" style="max-height: 200px; overflow-y: auto;">
                        @forelse($esp32Lecturas ?? [] as $lectura)
                            <div class="small border-bottom py-1">
                                <span class="text-primary">{{ $lectura->created_at->format('H:i:s') }}</span>
                                @if($lectura->tipo === 'gases_toxicos' && is_array($lectura->payload))
                                    <span class="badge badge-secondary">MQ-7: {{ $lectura->payload['mq7_co'] ?? '?' }}</span>
                                    <span class="badge badge-secondary">MQ-135: {{ $lectura->payload['mq135_aire'] ?? '?' }}</span>
                                    @if($lectura->payload['alerta'] ?? false)
                                        <span class="badge badge-danger">ALERTA</span>
                                    @endif
                                @elseif(is_array($lectura->payload))
                                    @foreach($lectura->payload as $k => $v)
                                        <span class="badge badge-secondary me-1">{{ $k }}: {{ is_array($v) ? json_encode($v) : $v }}</span>
                                    @endforeach
                                @else
                                    <span>{{ $lectura->tipo }}: {{ json_encode($lectura->payload) }}</span>
                                @endif
                            </div>
                        @empty
                            <div class="text-muted small">Sin lecturas aún</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function() {
    const LIVE_URL = '{{ route("api.sensor.esp32.live") }}';
    const POLL_INTERVAL_MS = 2000;
    const MAX_CHART_POINTS = 20;
    const MAX_TABLE_ROWS = {{ (int) request('esp32_per_page', 10) }};

    let lastSeenId = {{ (int) ($esp32Lecturas->max('id') ?? 0) }};
    let isFetching = false;
    let pollTimer = null;
    let chartPoints = [];
    const renderedEsp32Ids = new Set(
        Array.from(document.querySelectorAll('#esp32TableBody tr[data-esp32-id]'))
            .map(tr => Number(tr.getAttribute('data-esp32-id')))
            .filter(Boolean)
    );
    const renderedDatosIds = new Set(
        Array.from(document.querySelectorAll('#datosTableBody tr[data-record-id]'))
            .map(tr => Number(tr.getAttribute('data-record-id')))
            .filter(Boolean)
    );

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, m => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[m]));
    }

    function canPrependToEsp32Table() {
        const params = new URLSearchParams(window.location.search);
        const page = Number(params.get('esp32_page') || 1);
        const sort = params.get('esp32_sort') || 'created_at';
        const dir = params.get('esp32_dir') || 'desc';
        return page === 1 && sort === 'created_at' && dir === 'desc';
    }

    function canPrependToDatosTable() {
        const params = new URLSearchParams(window.location.search);
        const page = Number(params.get('page') || 1);
        const q = (params.get('q') || '').trim();
        const sort = params.get('sort') || 'created_at';
        const dir = params.get('dir') || 'desc';
        return page === 1 && q === '' && sort === 'created_at' && dir === 'desc';
    }

    function renderLiveChart() {
        if (window.updateEsp32DualCharts) {
            window.updateEsp32DualCharts(chartPoints);
        }
    }

    function appendChartPoints(newRows) {
        if (!newRows.length) return;
        const chronological = [...newRows].reverse();
        chronological.forEach(r => {
            if (!chartPoints.some(p => p.id === r.id)) {
                chartPoints.push({
                    id: r.id,
                    hora: r.hora || '',
                    fecha: r.fecha || r.hora || '',
                    mq7_co: r.mq7_co ?? 0,
                    mq135_aire: r.mq135_aire ?? 0,
                });
            }
        });
        if (chartPoints.length > MAX_CHART_POINTS) {
            chartPoints = chartPoints.slice(chartPoints.length - MAX_CHART_POINTS);
        }
        renderLiveChart();
    }

    function buildEsp32Row(l, isNew) {
        const mq7Val = l.mq7_co !== null && l.mq7_co !== undefined ? l.mq7_co : '?';
        const mq135Val = l.mq135_aire !== null && l.mq135_aire !== undefined ? l.mq135_aire : '?';
        const tipoAl = l.tipo_alerta || ((Boolean(l.alerta) || Number(mq7Val) > 2200 || Number(mq135Val) > 2850) ? 'alerta_gases' : 'normal');
        const isAlert = tipoAl !== 'normal';
        const mq7Badge = Number(mq7Val) > 2200 ? 'badge-danger' : 'badge-secondary';
        const mq135Badge = Number(mq135Val) > 2850 ? 'badge-danger' : 'badge-secondary';
        const mpuCell = (l.mpu6050_disponible === true && l.aceleracion_x_g !== null && l.aceleracion_x_g !== undefined)
            ? '<div>A(g): ' + Number(l.aceleracion_x_g).toFixed(2) + ', ' + Number(l.aceleracion_y_g).toFixed(2) + ', ' + Number(l.aceleracion_z_g).toFixed(2) + '</div>'
              + '<div class="text-muted">G(°/s): ' + Number(l.giroscopio_x_dps).toFixed(2) + ', ' + Number(l.giroscopio_y_dps).toFixed(2) + ', ' + Number(l.giroscopio_z_dps).toFixed(2) + '</div>'
            : (l.mpu6050_disponible === false ? '<span class="badge badge-warning">MPU no disponible</span>' : '<span class="text-muted">-</span>');
        const vibCell = l.vibracion_detectada ? '<span class="badge badge-warning">Vibración detectada</span>' : '<span class="badge badge-secondary">Sin vibración</span>';
        const alertBadge = tipoAl === 'alerta_combinada'
            ? '<span class="badge badge-danger">Alerta combinada</span>'
            : (tipoAl === 'alerta_gases'
                ? '<span class="badge badge-warning">Alerta de gases</span>'
                : (tipoAl === 'alerta_vibracion' ? '<span class="badge badge-info">Alerta de vibración</span>' : '<span class="badge badge-success">Normal</span>'));
        const trClass = (isAlert ? 'table-danger ' : '') + (isNew ? 'esp32-row-new' : '');

        return '<tr data-esp32-id="' + escapeHtml(l.id) + '" class="' + trClass.trim() + '">'
            + '<td class="text-primary">' + escapeHtml(l.hora || l.fecha || '-') + '</td>'
            + '<td><span class="badge ' + mq7Badge + '">' + escapeHtml(mq7Val) + '</span></td>'
            + '<td><span class="badge ' + mq135Badge + '">' + escapeHtml(mq135Val) + '</span></td>'
            + '<td class="small font-monospace">' + mpuCell + '</td>'
            + '<td>' + vibCell + '</td>'
            + '<td>' + alertBadge + '</td>'
            + '</tr>';
    }

    function buildDatosRow(l) {
        const payloadPretty = JSON.stringify(l.payload || {}, null, 2);
        return '<tr data-record-id="' + escapeHtml(l.id) + '" class="esp32-row-new">'
            + '<td>' + escapeHtml(l.id) + '</td>'
            + '<td>' + escapeHtml(l.device_id || 'esp32_gases_01') + '</td>'
            + '<td>' + escapeHtml(l.tipo || 'gases_toxicos') + '</td>'
            + '<td><pre class="sensor-payload">' + escapeHtml(payloadPretty) + '</pre></td>'
            + '<td>' + escapeHtml(l.fecha_iso ? l.fecha_iso.replace('T', ' ').slice(0, 19) : (l.fecha || '-')) + '</td>'
            + '</tr>';
    }

    function prependNewRows(lecturas) {
        if (!lecturas.length) return;
        const newestFirst = [...lecturas].sort((a, b) => b.id - a.id);

        if (canPrependToEsp32Table()) {
            const tbody = document.getElementById('esp32TableBody');
            if (tbody) {
                const emptyRow = tbody.querySelector('td[colspan="6"]');
                if (emptyRow) tbody.innerHTML = '';

                [...newestFirst].reverse().forEach(l => {
                    if (renderedEsp32Ids.has(l.id)) return;
                    renderedEsp32Ids.add(l.id);
                    tbody.insertAdjacentHTML('afterbegin', buildEsp32Row(l, true));
                });

                while (tbody.querySelectorAll('tr').length > MAX_TABLE_ROWS) {
                    tbody.removeChild(tbody.lastElementChild);
                }
            }
        }

        if (canPrependToDatosTable()) {
            const datosBody = document.getElementById('datosTableBody');
            if (datosBody) {
                [...newestFirst].reverse().forEach(l => {
                    if (renderedDatosIds.has(l.id)) return;
                    renderedDatosIds.add(l.id);
                    datosBody.insertAdjacentHTML('afterbegin', buildDatosRow(l));
                });
            }
        }

        const sideList = document.getElementById('esp32Lecturas');
        if (sideList) {
            if (sideList.textContent.includes('Sin lecturas aún')) {
                sideList.innerHTML = '';
            }
            [...newestFirst].reverse().forEach(l => {
                if (sideList.querySelector('[data-side-id="' + l.id + '"]')) return;
                const badgeAlert = l.alerta ? '<span class="badge badge-danger">ALERTA</span>' : '';
                const itemHtml = '<div data-side-id="' + escapeHtml(l.id) + '" class="small border-bottom py-1 esp32-row-new">'
                    + '<span class="text-primary">' + escapeHtml(l.hora || '-') + '</span> '
                    + '<span class="badge badge-secondary">MQ-7: ' + escapeHtml(l.mq7_co ?? '?') + '</span> '
                    + '<span class="badge badge-secondary">MQ-135: ' + escapeHtml(l.mq135_aire ?? '?') + '</span> '
                    + badgeAlert
                    + '</div>';
                sideList.insertAdjacentHTML('afterbegin', itemHtml);
                while (sideList.children.length > 10) {
                    sideList.removeChild(sideList.lastElementChild);
                }
            });
        }
    }

    function actualizarIndicadores(data) {
        const st = data.status || {};
        const ind = data.indicators || {};
        const syncTimeEl = document.getElementById('liveSyncTime');
        const syncDot = document.getElementById('liveSyncDot');

        if (syncTimeEl) syncTimeEl.textContent = data.checked_at || new Date().toLocaleTimeString();
        if (syncDot) {
            syncDot.className = 'esp32-sync-dot ' + (st.connected ? 'bg-success' : 'bg-warning');
        }

        if (ind.total_lecturas !== undefined) {
            const elTotal = document.getElementById('liveTotalRegistros');
            const elBadge = document.getElementById('liveTotalBadge');
            if (elTotal) elTotal.textContent = ind.total_lecturas;
            if (elBadge) elBadge.textContent = ind.total_lecturas;
        }
        if (ind.alertas_activas !== undefined) {
            const elAlert = document.getElementById('liveAlertasActivas');
            if (elAlert) {
                elAlert.textContent = ind.alertas_activas;
                elAlert.style.color = ind.alertas_activas > 0 ? 'var(--porco-critical)' : '';
            }
        }
        if (st.sensores) {
            const mq7 = st.sensores.mq7_co || {};
            const mq135 = st.sensores.mq135_aire || {};
            const elMq7 = document.getElementById('liveLastMq7');
            const elMq135 = document.getElementById('liveLastMq135');
            if (elMq7 && mq7.value !== null && mq7.value !== undefined) {
                elMq7.textContent = mq7.value + ' ADC';
                elMq7.style.color = mq7.severity === 'critico' ? 'var(--porco-critical)' : (mq7.severity === 'alto' ? 'var(--porco-warning)' : '');
            }
            if (elMq135 && mq135.value !== null && mq135.value !== undefined) {
                elMq135.textContent = mq135.value + ' ADC';
                elMq135.style.color = mq135.severity === 'critico' ? 'var(--porco-critical)' : (mq135.severity === 'alto' ? 'var(--porco-warning)' : '');
            }
        }
        if (st.ultima_conexion) {
            const elComm = document.getElementById('liveLastComm');
            if (elComm) {
                const d = new Date(st.ultima_conexion);
                elComm.textContent = d.toLocaleDateString() + ' ' + d.toLocaleTimeString() + ' (' + (st.ultima_conexion_humana || '') + ')';
            }
        }

        actualizarUIEsp32(st);
        if (st.mpu_sw && window.updateEsp32MpuSwCard) {
            window.updateEsp32MpuSwCard(st.mpu_sw);
        }
        if (ind.alertas_activas !== undefined && Number(ind.alertas_activas) > 0 && window.fetchGlobalAlertsNow) {
            window.fetchGlobalAlertsNow();
        }
    }

    function pollIncremental() {
        if (isFetching || document.hidden) return;
        isFetching = true;

        const params = [];
        if (lastSeenId > 0) params.push('since_id=' + lastSeenId);
        if (window.lastSeenVitalId > 0) params.push('since_vitals_id=' + window.lastSeenVitalId);
        const url = params.length ? (LIVE_URL + '?' + params.join('&')) : LIVE_URL;
        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(r => {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(data => {
                const lecturas = Array.isArray(data.lecturas) ? data.lecturas : [];
                if (data.incremental) {
                    if (lecturas.length > 0) {
                        prependNewRows(lecturas);
                        appendChartPoints(lecturas);
                    }
                } else if (chartPoints.length === 0 && lecturas.length > 0) {
                    appendChartPoints(lecturas);
                }

                if (data.indicators && Number(data.indicators.latest_id) > lastSeenId) {
                    lastSeenId = Number(data.indicators.latest_id);
                }
                actualizarIndicadores(data);
                if (data.vital_signs && window.updateEsp32VitalSignsUI) {
                    window.updateEsp32VitalSignsUI(data.vital_signs);
                }
            })
            .catch(() => {
                const syncDot = document.getElementById('liveSyncDot');
                if (syncDot) syncDot.className = 'esp32-sync-dot bg-danger';
            })
            .finally(() => {
                isFetching = false;
            });
    }

    window.actualizarUIEsp32 = function(data) {
        const statusEl = document.getElementById('esp32StatusText');
        const latencyEl = document.getElementById('esp32Latency');
        const statusDiv = document.getElementById('esp32Status');
        if (!statusEl || !latencyEl || !statusDiv) return;

        const state = data.connection_state || (data.connected ? 'conectado' : 'desconectado');
        if (state === 'conectado') {
            statusEl.innerHTML = '<span style="color:var(--porco-normal);font-size:1.2rem"><i class="fas fa-check-circle"></i> Conectado</span>';
            statusDiv.style.background = '#e8f5e9';
            latencyEl.textContent = data.ultima_conexion_humana ? ('Último dato: ' + data.ultima_conexion_humana) : '';
        } else if (state === 'sin_comunicacion_reciente') {
            statusEl.innerHTML = '<span style="color:var(--porco-warning);font-size:1.2rem"><i class="fas fa-exclamation-circle"></i> Sin comunicación reciente</span>';
            statusDiv.style.background = '#fff8e1';
            latencyEl.textContent = 'Sin datos desde hace ' + (data.segundos_sin_datos ?? '-') + 's';
        } else {
            statusEl.innerHTML = '<span style="color:var(--porco-critical);font-size:1.2rem"><i class="fas fa-times-circle"></i> Desconectado</span>';
            statusDiv.style.background = '#ffebee';
            latencyEl.textContent = data.segundos_sin_datos !== null && data.segundos_sin_datos !== undefined
                ? ('Sin datos desde hace ' + data.segundos_sin_datos + 's')
                : 'El ESP32 no responde. Verificá que esté encendido y en la misma red.';
        }
    };

    window.conectarEsp32 = function() {
        document.getElementById('esp32StatusText').innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Conectando...';
        fetch('{{ route("api.sensor.esp32.connect") }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        })
        .then(r => r.json())
        .then(data => {
            actualizarUIEsp32(data);
            pollIncremental();
        })
        .catch(() => {});
    };

    window.desconectarEsp32 = function() {
        fetch('{{ route("api.sensor.esp32.disconnect") }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        })
        .then(r => r.json())
        .then(() => {
            actualizarUIEsp32({ connected: false, connection_state: 'desconectado' });
        })
        .catch(() => {});
    };

    window.saveEsp32Config = function() {
        const ipInput = document.getElementById('esp32Ip');
        const ip = ipInput.value.trim();
        if (!ip || !/^((25[0-5]|2[0-4]\d|1?\d?\d)\.){3}(25[0-5]|2[0-4]\d|1?\d?\d)$/.test(ip)) {
            alert('Ingresa una dirección IPv4 válida (ej: 10.1.33.111)');
            return;
        }

        fetch('{{ route("api.sensor.esp32.config") }}', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify({ ip })
        })
        .then(r => r.json().then(d => ({ ok: r.ok, data: d })))
        .then(({ ok, data }) => {
            if (ok && data.success) {
                if (data.ip) ipInput.value = data.ip;
                alert(data.message || 'Dirección IP guardada correctamente');
            } else {
                const errMsg = (data.errors && data.errors.ip ? data.errors.ip[0] : data.message) || 'desconocido';
                alert('Error: ' + errMsg);
            }
        })
        .catch(() => alert('Error de red'));
    };

    document.addEventListener('DOMContentLoaded', function() {
        pollIncremental();
        pollTimer = setInterval(pollIncremental, POLL_INTERVAL_MS);
    });

    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) pollIncremental();
    });

    window.addEventListener('beforeunload', function() {
        if (pollTimer) clearInterval(pollTimer);
    });
})();
</script>
@endpush
@endsection
