@extends('layouts.app')
@section('title', 'ESP32 - Sensor Remoto')
@section('content')

<style>
#esp32Status { transition: all 0.3s ease; }
#esp32Status .status-dot {
    width: 14px; height: 14px; border-radius: 50%; display: inline-block; margin-right: 8px; animation: pulse 2s infinite;
}
@keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
.esp32-kpi-value { font-size: 1.55rem; font-weight: 700; line-height: 1.2; }
.esp32-sub-badge { font-size: 0.75rem; padding: 3px 8px; border-radius: 999px; }
</style>

<div class="row mb-3">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header card-header-primary d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div>
                    <h4 class="card-title mb-0">ESP32 — Sensor Remoto ({{ $deviceId }})</h4>
                    <p class="card-category mb-0">Monitoreo en tiempo real del dispositivo ESP32 y sensores MQ-7 / MQ-135 en la mina</p>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-light btn-sm" onclick="actualizarTodoESP32()">
                        <i class="material-icons" style="vertical-align: middle; font-size: 1rem;">refresh</i> Actualizar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- INDICADORES PRINCIPALES --}}
<div class="row mb-3">
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card mb-0 h-100">
            <div class="card-body">
                <small class="text-muted text-uppercase">Estado de Comunicación</small>
                <div class="esp32-kpi-value mt-1" id="kpiCommState">Verificando...</div>
                <small class="text-muted" id="kpiWifiHttp">WiFi: - | HTTP: -</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card mb-0 h-100">
            <div class="card-body">
                <small class="text-muted text-uppercase">Total de Lecturas</small>
                <div class="esp32-kpi-value mt-1" id="kpiTotalLecturas">{{ $lecturas->total() }}</div>
                <small class="text-muted">Registros recibidos (ADC)</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card mb-0 h-100">
            <div class="card-body">
                <small class="text-muted text-uppercase">Alertas Activas</small>
                <div class="esp32-kpi-value mt-1" id="kpiAlertasActivas">{{ $alertasEsp32->where('estado', 'activa')->count() }}</div>
                <small class="text-muted">Control anti-duplicidad activo</small>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6 mb-3">
        <div class="card mb-0 h-100">
            <div class="card-body">
                <small class="text-muted text-uppercase">Última Transmisión</small>
                <div class="esp32-kpi-value mt-1" style="font-size: 1.15rem;" id="kpiUltimaTransmision">{{ $ultimaConexion ? $ultimaConexion->diffForHumans() : 'Nunca' }}</div>
                <small class="text-muted" id="kpiAreaNombre">{{ $device?->area?->nombre ?? 'Mina Subterránea' }}</small>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-5 mb-4">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Estado del Dispositivo</h4>
            </div>
            <div class="card-body text-center py-4" id="esp32Status">
                <div class="mb-3">
                    <span class="status-dot" id="statusDot" style="background: var(--porco-warning);"></span>
                    <span id="statusText" style="font-size: 1.2rem; font-weight: 600;">Verificando...</span>
                </div>
                <div class="d-flex justify-content-center flex-wrap gap-2 mb-3">
                    <span class="badge badge-secondary" id="badgeWifi">WiFi: -</span>
                    <span class="badge badge-secondary" id="badgeHttp">HTTP: -</span>
                    <span class="badge badge-secondary" id="badgeOperativo">Operativo: -</span>
                </div>
                <div class="d-flex justify-content-center gap-3 mb-3">
                    <button class="btn btn-success" id="btnConnect" onclick="conectarESP32()" disabled>Conectar</button>
                    <button class="btn btn-danger" id="btnDisconnect" onclick="desconectarESP32()" disabled>Desconectar</button>
                </div>
                <p class="text-muted mb-0" style="font-size: 0.85rem;">
                    Última verificación: <span id="lastCheck">-</span>
                </p>
            </div>
        </div>

        {{-- MEDICIONES ACTUALES MQ-7 y MQ-135 --}}
        <div class="card">
            <div class="card-header">
                <h4 class="card-title mb-0">Sensores Conectados (Lectura ADC)</h4>
                <small class="text-muted">Valores crudos ADC (12 bits: 0–4095). No equivalen a ppm sin calibración.</small>
            </div>
            <div class="card-body">
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <strong>MQ-7 (Monóxido de Carbono)</strong>
                        <span class="badge badge-secondary" id="mq7EstadoBadge">Sin datos</span>
                    </div>
                    <div class="mt-2 d-flex justify-content-between align-items-baseline">
                        <span class="esp32-kpi-value" id="mq7Valor">- ADC</span>
                        <small class="text-muted">Umbral: &gt;{{ $thresholds['mq7_co']['warning'] }} / &gt;{{ $thresholds['mq7_co']['danger'] }} ADC</small>
                    </div>
                </div>
                <div class="border rounded p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <strong>MQ-135 (Calidad del Aire)</strong>
                        <span class="badge badge-secondary" id="mq135EstadoBadge">Sin datos</span>
                    </div>
                    <div class="mt-2 d-flex justify-content-between align-items-baseline">
                        <span class="esp32-kpi-value" id="mq135Valor">- ADC</span>
                        <small class="text-muted">Umbral: &gt;{{ $thresholds['mq135_aire']['warning'] }} / &gt;{{ $thresholds['mq135_aire']['danger'] }} ADC</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="card-title mb-0">Información y Configuración</h4>
                <button class="btn btn-sm btn-outline-primary" id="btnEditConfig" onclick="editarConfig()">Editar</button>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <small class="text-muted">Nombre:</small> <strong id="infoDeviceName">{{ $device?->nombre ?? 'ESP32 Gases Tóxicos' }}</strong><br>
                    <small class="text-muted">Device ID:</small> <code>{{ $deviceId }}</code>
                </div>
                <form id="esp32ConfigForm">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Dirección IP</label>
                        <input type="text" name="ip" id="esp32Ip" class="form-control" value="{{ $ip }}" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Dirección MAC</label>
                        <input type="text" name="mac" id="esp32Mac" class="form-control" value="{{ $mac }}" readonly>
                    </div>
                    <div id="configButtons" style="display:none;">
                        <button type="submit" class="btn btn-success btn-sm">Guardar</button>
                        <button type="button" class="btn btn-secondary btn-sm" onclick="cancelarEditar()">Cancelar</button>
                        <small id="configMsg" class="ms-2"></small>
                    </div>
                    <div id="configInfo" class="mt-2">
                        <small class="text-muted">Última lectura: <span id="infoUltimaLectura">{{ $ultimaConexion ? $ultimaConexion->diffForHumans() : 'Nunca' }}</span></small><br>
                        <small class="text-muted">Total lecturas: <span id="infoTotalLecturas">{{ $lecturas->total() }}</span></small>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7 mb-4">
        {{-- ALERTAS DEL ESP32 --}}
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h4 class="card-title mb-0">Alertas Generadas por el ESP32</h4>
                <a href="{{ route('alerts.index') }}" class="btn btn-sm btn-outline-primary">Ver Centro de Alertas</a>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Severidad</th>
                                <th>Sensor</th>
                                <th>Valor / Umbral</th>
                                <th>Área</th>
                                <th>Fecha / Estado</th>
                            </tr>
                        </thead>
                        <tbody id="esp32AlertasBody">
                            @forelse($alertasEsp32 as $a)
                                <tr>
                                    <td>
                                        <span class="badge {{ $a->nivel === 'critico' ? 'badge-danger' : 'badge-warning' }}">
                                            {{ strtoupper($a->nivel) }}
                                        </span>
                                    </td>
                                    <td>{{ $a->sensor_nombre ?? $a->origen }}</td>
                                    <td>
                                        @if($a->valor_registrado !== null)
                                            {{ number_format($a->valor_registrado, 0) }} ADC / &gt;{{ number_format($a->umbral_aplicado ?? 0, 0) }} ADC
                                        @else
                                            {{ $a->tipo }}
                                        @endif
                                    </td>
                                    <td>{{ $a->area ?? 'Mina Subterránea' }}</td>
                                    <td>
                                        <small>{{ ($a->ultima_medicion_en ?? $a->fecha_alerta)?->format('d/m/Y H:i:s') }}</small><br>
                                        <span class="badge {{ ($a->estado ?? 'activa') === 'activa' ? 'badge-danger' : 'badge-success' }}">
                                            {{ ucfirst($a->estado ?? 'activa') }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Sin alertas registradas para este dispositivo.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Últimas Lecturas</h4>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('sensors.esp32') }}" class="row mb-3 align-items-end" style="row-gap: 10px;">
                    <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
                    <div class="col-12 col-sm-7">
                        <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por tipo o dispositivo...">
                    </div>
                    <div class="col-12 col-sm-5 d-flex flex-wrap" style="gap: 8px;">
                        <button type="submit" class="btn btn-primary btn-sm flex-fill m-0"><i class="fas fa-search"></i> Buscar</button>
                        <a href="{{ route('sensors.esp32') }}" class="btn btn-secondary btn-sm flex-fill m-0"><i class="fas fa-times"></i> Limpiar</a>
                    </div>
                </form>

                <x-table-toolbar
                    :paginator="$lecturas"
                    :sort-options="['recibido_en' => 'Fecha recibido', 'id' => 'ID', 'tipo' => 'Tipo']"
                    :current-sort="$sort['key']"
                    :current-dir="$sort['dir']"
                    default-sort="recibido_en"
                    default-dir="desc"
                    label="lecturas"
                />

                @if($lecturas->isEmpty())
                    <div class="alert alert-info mb-0" id="emptyLecturasAlert">
                        No se han recibido lecturas del ESP32. Conecta el dispositivo para comenzar a recibir datos.
                    </div>
                    <div class="table-responsive" id="liveLecturasContainer" style="display:none;">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Tipo</th>
                                    <th>Payload (ADC)</th>
                                    <th>Recibido</th>
                                </tr>
                            </thead>
                            <tbody id="esp32LecturasBody"></tbody>
                        </table>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <x-sortable-th column="id" label="ID" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                    <x-sortable-th column="tipo" label="Tipo" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                    <th>Payload (ADC)</th>
                                    <x-sortable-th column="recibido_en" label="Recibido" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                </tr>
                            </thead>
                            <tbody id="esp32LecturasBody">
                                @foreach($lecturas as $l)
                                <tr>
                                    <td>{{ $l->id }}</td>
                                    <td><span class="badge badge-info">{{ $l->tipo ?? 'N/A' }}</span></td>
                                    <td>
                                        @if(is_array($l->payload))
                                            @foreach($l->payload as $k => $v)
                                                <span class="badge badge-secondary me-1">{{ $k }}: {{ is_array($v) ? json_encode($v) : $v }}</span>
                                            @endforeach
                                        @else
                                            <code>{{ json_encode($l->payload) }}</code>
                                        @endif
                                    </td>
                                    <td>{{ $l->recibido_en ? $l->recibido_en->format('d/m/Y H:i:s') : $l->created_at->format('d/m/Y H:i:s') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <x-table-pagination :paginator="$lecturas" label="lecturas" />
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
var esp32Conectado = false;
var intervaloLive = null;
var isFetchingEsp32 = false;
var lastSeenEsp32Id = {{ (int) ($lecturas->max('id') ?? 0) }};

document.addEventListener('DOMContentLoaded', function() {
    actualizarTodoESP32();
    intervaloLive = setInterval(actualizarTodoESP32, 2000);
});

window.addEventListener('beforeunload', function() {
    if (intervaloLive) clearInterval(intervaloLive);
});

function badgeClassPorSeveridad(sev) {
    if (sev === 'critico') return 'badge-danger';
    if (sev === 'alto') return 'badge-warning';
    if (sev === 'normal') return 'badge-success';
    return 'badge-secondary';
}

function textoEstadoConexion(state) {
    if (state === 'conectado') return 'Conectado';
    if (state === 'sin_comunicacion_reciente') return 'Sin comunicación reciente';
    return 'Desconectado';
}

function actualizarTodoESP32() {
    if (isFetchingEsp32 || document.hidden) return;
    isFetchingEsp32 = true;
    fetch('{{ route("api.sensor.esp32.live") }}', { headers: { 'Accept': 'application/json' } })
        .then(function(r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(function(data) {
            var st = data.status || {};
            var connState = st.connection_state || 'desconectado';
            var dot = document.getElementById('statusDot');
            var text = document.getElementById('statusText');
            var btnC = document.getElementById('btnConnect');
            var btnD = document.getElementById('btnDisconnect');

            document.getElementById('lastCheck').textContent = data.checked_at || new Date().toLocaleTimeString();
            esp32Conectado = !!st.connected;

            var labelConn = textoEstadoConexion(connState);
            text.textContent = labelConn;
            document.getElementById('kpiCommState').textContent = labelConn;

            if (connState === 'conectado') {
                dot.style.background = 'var(--porco-normal)';
                btnC.disabled = true; btnD.disabled = false;
            } else if (connState === 'sin_comunicacion_reciente') {
                dot.style.background = 'var(--porco-warning)';
                btnC.disabled = false; btnD.disabled = false;
            } else {
                dot.style.background = 'var(--porco-critical)';
                btnC.disabled = false; btnD.disabled = true;
            }

            document.getElementById('badgeWifi').textContent = 'WiFi: ' + (st.wifi_state || '-');
            document.getElementById('badgeHttp').textContent = 'HTTP: ' + (st.http_state || '-');
            document.getElementById('badgeOperativo').textContent = 'Operativo: ' + (st.operative_state || '-');
            document.getElementById('kpiWifiHttp').textContent = 'WiFi: ' + (st.wifi_state || '-') + ' | HTTP: ' + (st.http_state || '-');

            if (data.indicators) {
                document.getElementById('kpiTotalLecturas').textContent = data.indicators.total_lecturas;
                document.getElementById('infoTotalLecturas').textContent = data.indicators.total_lecturas;
                document.getElementById('kpiAlertasActivas').textContent = data.indicators.alertas_activas;
                document.getElementById('kpiUltimaTransmision').textContent = data.indicators.ultima_transmision;
                document.getElementById('infoUltimaLectura').textContent = data.indicators.ultima_transmision;
            }
            if (data.device) {
                document.getElementById('kpiAreaNombre').textContent = data.device.area || 'Mina Subterránea';
                document.getElementById('infoDeviceName').textContent = data.device.nombre || 'ESP32 Gases Tóxicos';
            }

            if (st.sensores) {
                var mq7 = st.sensores.mq7_co || {};
                var mq135 = st.sensores.mq135_aire || {};
                document.getElementById('mq7Valor').textContent = (mq7.value !== null && mq7.value !== undefined) ? (mq7.value + ' ADC') : '- ADC';
                var mq7Badge = document.getElementById('mq7EstadoBadge');
                mq7Badge.textContent = mq7.label || 'Sin datos';
                mq7Badge.className = 'badge ' + badgeClassPorSeveridad(mq7.severity);

                document.getElementById('mq135Valor').textContent = (mq135.value !== null && mq135.value !== undefined) ? (mq135.value + ' ADC') : '- ADC';
                var mq135Badge = document.getElementById('mq135EstadoBadge');
                mq135Badge.textContent = mq135.label || 'Sin datos';
                mq135Badge.className = 'badge ' + badgeClassPorSeveridad(mq135.severity);
            }

            renderAlertasESP32(data.alertas || []);
            if (!window.location.search.includes('q=') && !window.location.search.includes('page=')) {
                renderLecturasESP32(data.lecturas || []);
            }
        })
        .catch(function() {
            document.getElementById('lastCheck').textContent = new Date().toLocaleTimeString();
            document.getElementById('statusDot').style.background = 'var(--porco-critical)';
            document.getElementById('statusText').textContent = 'Error de comunicación';
            document.getElementById('kpiCommState').textContent = 'Error de comunicación';
        })
        .finally(function() { isFetchingEsp32 = false; });
}

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, function(m) {
        return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[m];
    });
}

function renderAlertasESP32(alertas) {
    var tbody = document.getElementById('esp32AlertasBody');
    if (!tbody) return;
    if (!alertas.length) {
        tbody.innerHTML = '<tr><td colspan="5" class="text-center text-muted">Sin alertas registradas para este dispositivo.</td></tr>';
        return;
    }
    tbody.innerHTML = alertas.map(function(a) {
        var sevClass = a.nivel === 'critico' ? 'badge-danger' : 'badge-warning';
        var estClass = a.estado === 'activa' ? 'badge-danger' : 'badge-success';
        var valTxt = a.valor_registrado !== null && a.valor_registrado !== undefined
            ? Math.round(a.valor_registrado) + ' ADC / >' + Math.round(a.umbral_aplicado || 0) + ' ADC'
            : escapeHtml(a.tipo);
        return '<tr>'
            + '<td><span class="badge ' + sevClass + '">' + escapeHtml(String(a.nivel || '').toUpperCase()) + '</span></td>'
            + '<td>' + escapeHtml(a.sensor_nombre) + '</td>'
            + '<td>' + valTxt + '</td>'
            + '<td>' + escapeHtml(a.area) + '</td>'
            + '<td><small>' + escapeHtml(a.ultima_medicion || a.fecha) + '</small><br>'
            + '<span class="badge ' + estClass + '">' + escapeHtml(a.estado === 'activa' ? 'Activa' : 'Resuelta') + '</span></td>'
            + '</tr>';
    }).join('');
}

function renderLecturasESP32(lecturas) {
    var tbody = document.getElementById('esp32LecturasBody');
    if (!tbody || !lecturas.length) return;
    var emptyAlert = document.getElementById('emptyLecturasAlert');
    var liveContainer = document.getElementById('liveLecturasContainer');
    if (emptyAlert) emptyAlert.style.display = 'none';
    if (liveContainer) liveContainer.style.display = 'block';

    tbody.innerHTML = lecturas.map(function(l) {
        return '<tr>'
            + '<td>' + escapeHtml(l.id) + '</td>'
            + '<td><span class="badge badge-info">' + escapeHtml(l.tipo || 'gases_toxicos') + '</span></td>'
            + '<td>'
            + '<span class="badge badge-secondary me-1">mq7_co: ' + escapeHtml(l.mq7_co) + '</span>'
            + '<span class="badge badge-secondary me-1">mq135_aire: ' + escapeHtml(l.mq135_aire) + '</span>'
            + '<span class="badge badge-secondary me-1">alerta: ' + (l.alerta ? 'true' : 'false') + '</span>'
            + '</td>'
            + '<td>' + escapeHtml(l.fecha) + '</td>'
            + '</tr>';
    }).join('');
}

function conectarESP32() {
    fetch('{{ route("api.sensor.esp32.connect") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    }).finally(function() { actualizarTodoESP32(); });
}

function desconectarESP32() {
    fetch('{{ route("api.sensor.esp32.disconnect") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    }).finally(function() { actualizarTodoESP32(); });
}

var savedEsp32Ip = @json($ip);

function editarConfig() {
    document.getElementById('esp32Ip').readOnly = false;
    document.getElementById('configButtons').style.display = 'block';
    document.getElementById('btnEditConfig').style.display = 'none';
}

function cancelarEditar() {
    document.getElementById('esp32Ip').readOnly = true;
    document.getElementById('configButtons').style.display = 'none';
    document.getElementById('btnEditConfig').style.display = 'inline-block';
    document.getElementById('esp32Ip').value = savedEsp32Ip;
}

document.getElementById('esp32ConfigForm').addEventListener('submit', function(e) {
    e.preventDefault();
    var btn = this.querySelector('button[type="submit"]');
    var msg = document.getElementById('configMsg');
    var ipVal = document.getElementById('esp32Ip').value.trim();
    if (!/^(\d{1,3}\.){3}\d{1,3}$/.test(ipVal)) {
        msg.textContent = 'Formato de IPv4 inválido';
        msg.style.color = 'var(--porco-critical)';
        return;
    }
    btn.disabled = true; msg.textContent = 'Guardando...';

    fetch('{{ route("api.sensor.esp32.config") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        body: JSON.stringify({ ip: ipVal })
    })
    .then(function(r) { return r.json().then(function(d) { return { ok: r.ok, data: d }; }); })
    .then(function(res) {
        var data = res.data || {};
        if (res.ok && data.success) {
            savedEsp32Ip = data.ip || ipVal;
            document.getElementById('esp32Ip').value = savedEsp32Ip;
            msg.textContent = data.message || 'Guardado correctamente';
            msg.style.color = 'var(--porco-normal)';
            cancelarEditar();
            setTimeout(function() { msg.textContent = ''; }, 3000);
        } else {
            msg.textContent = (data.errors && data.errors.ip ? data.errors.ip[0] : data.message) || 'Error al guardar';
            msg.style.color = 'var(--porco-critical)';
        }
    })
    .catch(function() {
        msg.textContent = 'Error de conexión';
        msg.style.color = 'var(--porco-critical)';
    })
    .finally(function() { btn.disabled = false; });
});
</script>
@endpush
@endsection
