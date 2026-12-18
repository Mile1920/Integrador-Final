{{--
    Tarjeta independiente para el ESP32 N.º 2 (Signos Vitales: MAX30102 + OLED SSD1306).
    Muestra estado de conexión, validez de señal, BPM y SpO2 actuales (sin retener valores
    anteriores cuando no hay señal) y su historial separado de `esp32_signos_01`.
--}}
<div class="card mt-4" id="esp32VitalSignsCard">
    <div class="card-header card-header-primary d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
        <div>
            <h5 class="card-title mb-0">
                <i class="fas fa-heartbeat"></i> ESP32 N.º 2 — Signos Vitales (MAX30102 + OLED)
            </h5>
            <small class="text-white-50">
                Dispositivo: <code>esp32_signos_01</code> · Estado de conexión:
                <strong id="vitalConnBadge">Verificando...</strong> · Señal:
                <strong id="vitalSignalBadge">Sin datos</strong>
            </small>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <small class="text-white-50 me-2">
                <span id="vitalTotalBadge">{{ isset($vitalLecturas) ? $vitalLecturas->total() : 0 }}</span> registros
            </small>
            <button type="button" class="btn btn-success btn-sm m-0" onclick="conectarEsp32Signos()">
                <i class="fas fa-plug"></i> Conectar
            </button>
            <button type="button" class="btn btn-danger btn-sm m-0" onclick="desconectarEsp32Signos()">
                <i class="fas fa-power-off"></i> Desconectar
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-3 col-6 mb-2">
                <div class="p-3 border rounded h-100 text-center">
                    <small class="text-muted d-block">Ritmo Cardíaco (BPM)</small>
                    <h3 class="mb-0 font-weight-bold text-info" id="vitalCurrentBpm">--</h3>
                    <small class="text-muted">Rango ref.: 50–120 bpm</small>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-2">
                <div class="p-3 border rounded h-100 text-center">
                    <small class="text-muted d-block">Saturación SpO2</small>
                    <h3 class="mb-0 font-weight-bold text-success" id="vitalCurrentSpo2">--</h3>
                    <small class="text-muted">Mínimo ref.: &ge;90%</small>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-2">
                <div class="p-3 border rounded h-100 text-center">
                    <small class="text-muted d-block">Estado de Señal MAX30102</small>
                    <div class="mt-2" id="vitalSignalDetail">
                        <span class="badge badge-secondary">Esperando señal</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-2">
                <div class="p-3 border rounded h-100 text-center">
                    <small class="text-muted d-block">Última Comunicación</small>
                    <strong class="d-block mt-2" id="vitalLastComm">Nunca</strong>
                    <small class="text-muted">Alertas activas: <span id="vitalActiveAlerts">0</span></small>
                </div>
            </div>
        </div>

        {{-- Gráfica independiente en vivo de Ritmo Cardíaco (BPM) --}}
        <div class="mb-3 p-3 rounded border" style="background: rgba(15, 23, 42, 0.78); border-color: rgba(56, 189, 248, 0.25) !important;">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                <div>
                    <div class="small font-weight-bold text-info text-uppercase" style="letter-spacing: 0.04em;">
                        Monitoreo de Ritmo Cardíaco (BPM — MAX30102)
                    </div>
                    <small class="text-muted">Solo grafica lecturas con señal válida · Rango ref.: 50–120 bpm</small>
                </div>
                <div class="text-right small">
                    <span class="text-muted">Actual:</span> <strong id="vitalBpmChartActual" class="text-info">--</strong>
                    <span class="text-muted ml-2">Mín:</span> <strong id="vitalBpmChartMin" class="text-light">--</strong>
                    <span class="text-muted ml-2">Máx:</span> <strong id="vitalBpmChartMax" class="text-light">--</strong>
                </div>
            </div>
            <div style="position: relative; height: 150px;">
                <canvas id="vitalBpmChartCanvas" style="width: 100%; height: 150px; display: block;"></canvas>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-hover table-striped mb-0">
                <thead class="table-primary">
                    <tr>
                        <th>Hora</th>
                        <th>BPM</th>
                        <th>SpO2 (%)</th>
                        <th>Señal Válida</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody id="vitalSignsTableBody">
                    @forelse($vitalLecturas ?? [] as $v)
                        @php
                            $vp = is_array($v->payload) ? $v->payload : [];
                            $vValid = (bool) ($vp['senal_valida'] ?? false) && (($vp['estado'] ?? '') === 'activo');
                        @endphp
                        <tr data-vital-id="{{ $v->id }}">
                            <td class="text-primary">{{ ($v->recibido_en ?? $v->created_at)?->format('H:i:s') }}</td>
                            <td>{{ $vValid && isset($vp['bpm']) ? number_format((float) $vp['bpm'], 1) . ' bpm' : '--' }}</td>
                            <td>{{ $vValid && isset($vp['spo2']) ? number_format((float) $vp['spo2'], 1) . ' %' : '--' }}</td>
                            <td>
                                <span class="badge {{ $vValid ? 'badge-success' : 'badge-secondary' }}">
                                    {{ $vValid ? 'Válida' : 'Sin señal' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $vValid ? 'badge-info' : 'badge-warning' }}">
                                    {{ $vp['estado'] ?? 'sin_senal' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-3">
                                Sin lecturas registradas aún para <code>esp32_signos_01</code>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(isset($vitalLecturas))
            <div class="mt-2">
                {{ $vitalLecturas->links() }}
            </div>
        @endif
    </div>
</div>

<script>
(function() {
    const seenVitalIds = new Set(
        Array.from(document.querySelectorAll('#vitalSignsTableBody tr[data-vital-id]'))
            .map(tr => Number(tr.getAttribute('data-vital-id')))
            .filter(Boolean)
    );
    window.lastSeenVitalId = Math.max(0, ...Array.from(seenVitalIds));

    function escV(v) {
        return String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    /**
     * Actualiza en tiempo real las tarjetas y tabla del ESP32 N.º 2 sin mezclar
     * los datos con gases tóxicos y limpiando BPM/SpO2 a "--" cuando no hay señal.
     */
    window.updateEsp32VitalSignsUI = function(vital) {
        if (!vital) return;
        const st = vital.status || {};
        const ind = vital.indicators || {};

        if (ind.latest_id && Number(ind.latest_id) > window.lastSeenVitalId) {
            window.lastSeenVitalId = Number(ind.latest_id);
        }

        const connEl = document.getElementById('vitalConnBadge');
        if (connEl) {
            connEl.textContent = st.connection_state === 'conectado'
                ? 'Conectado'
                : (st.connection_state === 'sin_comunicacion_reciente' ? 'Sin comunicación reciente' : 'Desconectado');
        }

        const sigText = st.senal_valida
            ? 'Señal activa'
            : (st.estado_senal === 'senal_insuficiente' ? 'Señal insuficiente' : (st.connected ? 'Sin señal' : 'Desconectado'));
        const sigEl = document.getElementById('vitalSignalBadge');
        const sigDetail = document.getElementById('vitalSignalDetail');
        if (sigEl) sigEl.textContent = sigText;
        if (sigDetail) {
            const cls = st.senal_valida ? 'badge-success' : (st.connected ? 'badge-warning' : 'badge-danger');
            sigDetail.innerHTML = '<span class="badge ' + cls + '">' + escV(sigText) + '</span>';
        }

        // Regla estricta: si no hay señal válida, no conservar valores anteriores
        const bpmEl = document.getElementById('vitalCurrentBpm');
        const spo2El = document.getElementById('vitalCurrentSpo2');
        if (bpmEl) bpmEl.textContent = (st.senal_valida && st.bpm !== null && st.bpm !== undefined) ? (Number(st.bpm).toFixed(1) + ' bpm') : '--';
        if (spo2El) spo2El.textContent = (st.senal_valida && st.spo2 !== null && st.spo2 !== undefined) ? (Number(st.spo2).toFixed(1) + ' %') : '--';

        const totalEl = document.getElementById('vitalTotalBadge');
        const commEl = document.getElementById('vitalLastComm');
        const alertEl = document.getElementById('vitalActiveAlerts');
        if (totalEl && ind.total_lecturas !== undefined) totalEl.textContent = ind.total_lecturas;
        if (commEl) commEl.textContent = st.ultima_conexion_humana || 'Nunca';
        if (alertEl && ind.alertas_activas !== undefined) alertEl.textContent = ind.alertas_activas;

        const rows = Array.isArray(vital.lecturas) ? vital.lecturas : [];
        const tbody = document.getElementById('vitalSignsTableBody');
        if (tbody && rows.length > 0 && vital.incremental) {
            const empty = tbody.querySelector('td[colspan="5"]');
            if (empty) tbody.innerHTML = '';
            const ordered = [...rows].sort((a, b) => a.id - b.id);
            ordered.forEach(r => {
                if (seenVitalIds.has(r.id)) return;
                seenVitalIds.add(r.id);
                const valid = Boolean(r.senal_valida) && r.estado === 'activo';
                const html = '<tr data-vital-id="' + escV(r.id) + '">'
                    + '<td class="text-primary">' + escV(r.hora || '-') + '</td>'
                    + '<td>' + (valid && r.bpm !== null ? escV(Number(r.bpm).toFixed(1) + ' bpm') : '--') + '</td>'
                    + '<td>' + (valid && r.spo2 !== null ? escV(Number(r.spo2).toFixed(1) + ' %') : '--') + '</td>'
                    + '<td><span class="badge ' + (valid ? 'badge-success' : 'badge-secondary') + '">' + (valid ? 'Válida' : 'Sin señal') + '</span></td>'
                    + '<td><span class="badge ' + (valid ? 'badge-info' : 'badge-warning') + '">' + escV(r.estado) + '</span></td>'
                    + '</tr>';
                tbody.insertAdjacentHTML('afterbegin', html);
                if (valid && r.bpm !== null && r.bpm !== undefined) {
                    pushVitalBpmPoint({ id: r.id, hora: r.hora || '', bpm: Number(r.bpm) });
                }
            });
            while (tbody.querySelectorAll('tr').length > 10) tbody.removeChild(tbody.lastElementChild);
        }
        drawVitalBpmChart();
    };

    const vitalBpmPoints = [
        @foreach(collect($vitalLecturas?->items() ?? [])->reverse() as $vInit)
            @php
                $vpInit = is_array($vInit->payload) ? $vInit->payload : [];
                $vValidInit = (bool) ($vpInit['senal_valida'] ?? false) && (($vpInit['estado'] ?? '') === 'activo');
            @endphp
            @if($vValidInit && isset($vpInit['bpm']) && $vpInit['bpm'] !== null)
                { id: {{ (int) $vInit->id }}, hora: @json(($vInit->recibido_en ?? $vInit->created_at)?->format('H:i:s')), bpm: {{ (float) $vpInit['bpm'] }} },
            @endif
        @endforeach
    ];

    function pushVitalBpmPoint(pt) {
        if (!vitalBpmPoints.some(p => p.id === pt.id)) {
            vitalBpmPoints.push(pt);
        }
        if (vitalBpmPoints.length > 25) vitalBpmPoints.shift();
    }

    function drawVitalBpmChart() {
        const canvas = document.getElementById('vitalBpmChartCanvas');
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        const rect = canvas.getBoundingClientRect();
        const w = Math.max(300, Math.floor(rect.width || canvas.parentElement.clientWidth || 500));
        const h = 150;
        if (canvas.width !== w || canvas.height !== h) {
            canvas.width = w;
            canvas.height = h;
        }
        ctx.clearRect(0, 0, w, h);

        const actualEl = document.getElementById('vitalBpmChartActual');
        const minEl = document.getElementById('vitalBpmChartMin');
        const maxEl = document.getElementById('vitalBpmChartMax');

        if (!vitalBpmPoints.length) {
            if (actualEl) actualEl.textContent = '--';
            if (minEl) minEl.textContent = '--';
            if (maxEl) maxEl.textContent = '--';
            ctx.fillStyle = '#94a3b8';
            ctx.font = '12px sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('Esperando lecturas válidas de ritmo cardíaco (BPM)...', w / 2, h / 2);
            return;
        }

        const vals = vitalBpmPoints.map(p => p.bpm);
        const minV = Math.min(...vals, 45);
        const maxV = Math.max(...vals, 125);
        const span = Math.max(10, maxV - minV);
        const padL = 42, padR = 14, padT = 14, padB = 24;
        const plotW = w - padL - padR;
        const plotH = h - padT - padB;

        if (actualEl) actualEl.textContent = vals[vals.length - 1].toFixed(1) + ' bpm';
        if (minEl) minEl.textContent = Math.min(...vals).toFixed(1) + ' bpm';
        if (maxEl) maxEl.textContent = Math.max(...vals).toFixed(1) + ' bpm';

        const yFor = (val) => padT + plotH - ((val - minV) / span) * plotH;

        // Líneas de referencia 50 y 120 bpm
        [50, 120].forEach(ref => {
            const ry = yFor(ref);
            ctx.save();
            ctx.setLineDash([4, 4]);
            ctx.strokeStyle = 'rgba(245, 158, 11, 0.45)';
            ctx.beginPath();
            ctx.moveTo(padL, ry);
            ctx.lineTo(w - padR, ry);
            ctx.stroke();
            ctx.restore();
            ctx.fillStyle = '#94a3b8';
            ctx.font = '10px monospace';
            ctx.textAlign = 'right';
            ctx.fillText(String(ref), padL - 6, ry + 3);
        });

        // Área y línea BPM
        ctx.beginPath();
        vitalBpmPoints.forEach((p, idx) => {
            const x = padL + (vitalBpmPoints.length === 1 ? plotW / 2 : (idx / (vitalBpmPoints.length - 1)) * plotW);
            const y = yFor(p.bpm);
            if (idx === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        });
        ctx.strokeStyle = '#38bdf8';
        ctx.lineWidth = 2.2;
        ctx.stroke();

        vitalBpmPoints.forEach((p, idx) => {
            const x = padL + (vitalBpmPoints.length === 1 ? plotW / 2 : (idx / (vitalBpmPoints.length - 1)) * plotW);
            const y = yFor(p.bpm);
            ctx.beginPath();
            ctx.arc(x, y, 3, 0, Math.PI * 2);
            ctx.fillStyle = (p.bpm < 50 || p.bpm > 120) ? '#f43f5e' : '#38bdf8';
            ctx.fill();
        });

        ctx.fillStyle = '#94a3b8';
        ctx.font = '10px monospace';
        ctx.textAlign = 'left';
        ctx.fillText(vitalBpmPoints[0].hora || '', padL, h - 6);
        if (vitalBpmPoints.length > 1) {
            ctx.textAlign = 'right';
            ctx.fillText(vitalBpmPoints[vitalBpmPoints.length - 1].hora || '', w - padR, h - 6);
        }
    }

    drawVitalBpmChart();
    window.addEventListener('resize', drawVitalBpmChart);

    window.conectarEsp32Signos = function() {
        fetch('{{ route("api.sensor.esp32.connect") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ device_id: 'esp32_signos_01' })
        })
        .then(r => r.json())
        .then(data => {
            if (typeof window.showInfo === 'function') {
                window.showInfo(data.mensaje || 'Verificando esp32_signos_01');
            }
            if (window.pollEsp32Dashboard) window.pollEsp32Dashboard(true);
        })
        .catch(() => {});
    };

    window.desconectarEsp32Signos = function() {
        fetch('{{ route("api.sensor.esp32.disconnect") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({ device_id: 'esp32_signos_01' })
        })
        .then(r => r.json())
        .then(data => {
            const connEl = document.getElementById('vitalConnBadge');
            if (connEl) connEl.textContent = 'Desconectado';
            if (typeof window.showInfo === 'function') {
                window.showInfo(data.message || 'esp32_signos_01 desconectado manualmente');
            }
        })
        .catch(() => {});
    };
})();
</script>
