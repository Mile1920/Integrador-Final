{{-- Tarjeta en tiempo real para MPU-6050 (aceleración / giroscopio) y SW-1801P (vibración) de esp32_gases_01 --}}
@php
    $latestGas = ($esp32Lecturas ?? collect())->first();
    $latestPayload = is_array($latestGas?->payload) ? $latestGas->payload : [];
    $mpuDisp = $latestGas?->mpu6050_disponible ?? (array_key_exists('mpu6050_disponible', $latestPayload) ? (bool) $latestPayload['mpu6050_disponible'] : null);
    $ax = $latestGas?->aceleracion_x_g ?? ($latestPayload['aceleracion_x_g'] ?? null);
    $ay = $latestGas?->aceleracion_y_g ?? ($latestPayload['aceleracion_y_g'] ?? null);
    $az = $latestGas?->aceleracion_z_g ?? ($latestPayload['aceleracion_z_g'] ?? null);
    $gx = $latestGas?->giroscopio_x_dps ?? ($latestPayload['giroscopio_x_dps'] ?? null);
    $gy = $latestGas?->giroscopio_y_dps ?? ($latestPayload['giroscopio_y_dps'] ?? null);
    $gz = $latestGas?->giroscopio_z_dps ?? ($latestPayload['giroscopio_z_dps'] ?? null);
    $vibDet = (bool) ($latestGas?->vibracion_detectada ?? ($latestPayload['vibracion_detectada'] ?? false));
    $alertaGas = (bool) ($latestGas?->alerta_gases ?? ($latestPayload['alerta_gases'] ?? ($latestPayload['alerta'] ?? false)));
    $tipoAlertaInit = ($alertaGas && $vibDet)
        ? 'alerta_combinada'
        : ($alertaGas ? 'alerta_gases' : ($vibDet ? 'alerta_vibracion' : 'normal'));

    $badgeMeta = [
        'normal' => ['label' => 'Normal', 'cls' => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40'],
        'alerta_gases' => ['label' => 'Alerta de gases', 'cls' => 'bg-amber-500/20 text-amber-300 border-amber-500/40'],
        'alerta_vibracion' => ['label' => 'Alerta de vibración', 'cls' => 'bg-violet-500/20 text-violet-300 border-violet-500/40'],
        'alerta_combinada' => ['label' => 'Alerta combinada', 'cls' => 'bg-rose-500/20 text-rose-300 border-rose-500/40'],
    ][$tipoAlertaInit];
@endphp

<div class="rounded-xl border border-slate-700/60 bg-slate-900/75 p-4 mb-5" id="esp32-mpu-sw-card">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
        <div>
            <h4 class="text-sm font-semibold text-white flex items-center gap-2">
                <span>📡</span>
                <span>Movimiento (MPU-6050) y Vibración (SW-1801P) — {{ config('esp32.device_id', 'esp32_gases_01') }}</span>
            </h4>
            <p class="text-[11px] text-slate-400 mt-0.5">
                Telemetría inercial y detección de vibración en tiempo real. No representa diagnóstico de estabilidad estructural.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <span id="mpu-sw-overall-badge" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border {{ $badgeMeta['cls'] }}">
                {{ $badgeMeta['label'] }}
            </span>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
        {{-- Estado MPU-6050 --}}
        <div class="rounded-lg border border-slate-700/50 bg-slate-950/60 p-3">
            <div class="text-[11px] uppercase tracking-wider text-slate-400">Estado MPU-6050</div>
            <div class="mt-1.5" id="mpu-disponible-badge">
                @if($mpuDisp === true)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">Disponible</span>
                @elseif($mpuDisp === false)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-500/20 text-amber-300 border border-amber-500/30">No disponible</span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-700/60 text-slate-300 border border-slate-600/40">Sin datos</span>
                @endif
            </div>
            <div class="text-[11px] text-slate-400 mt-2">
                Dispositivo: <span id="mpu-estado-dispositivo" class="text-slate-200 font-medium">{{ $latestGas?->estado_dispositivo ?? ($latestPayload['estado'] ?? '--') }}</span>
            </div>
        </div>

        {{-- Aceleración X, Y, Z (g) --}}
        <div class="rounded-lg border border-slate-700/50 bg-slate-950/60 p-3">
            <div class="text-[11px] uppercase tracking-wider text-slate-400">Aceleración (g)</div>
            <div class="mt-1.5 grid grid-cols-3 gap-1.5 text-center font-mono text-xs">
                <div class="rounded bg-slate-900/90 px-1.5 py-1 border border-slate-800">
                    <div class="text-[10px] text-slate-400">X</div>
                    <div id="mpu-ax" class="text-sky-300 font-semibold">{{ ($mpuDisp === true && $ax !== null) ? number_format((float)$ax, 4) : '--' }}</div>
                </div>
                <div class="rounded bg-slate-900/90 px-1.5 py-1 border border-slate-800">
                    <div class="text-[10px] text-slate-400">Y</div>
                    <div id="mpu-ay" class="text-sky-300 font-semibold">{{ ($mpuDisp === true && $ay !== null) ? number_format((float)$ay, 4) : '--' }}</div>
                </div>
                <div class="rounded bg-slate-900/90 px-1.5 py-1 border border-slate-800">
                    <div class="text-[10px] text-slate-400">Z</div>
                    <div id="mpu-az" class="text-sky-300 font-semibold">{{ ($mpuDisp === true && $az !== null) ? number_format((float)$az, 4) : '--' }}</div>
                </div>
            </div>
        </div>

        {{-- Giroscopio X, Y, Z (°/s) --}}
        <div class="rounded-lg border border-slate-700/50 bg-slate-950/60 p-3">
            <div class="text-[11px] uppercase tracking-wider text-slate-400">Giroscopio (°/s)</div>
            <div class="mt-1.5 grid grid-cols-3 gap-1.5 text-center font-mono text-xs">
                <div class="rounded bg-slate-900/90 px-1.5 py-1 border border-slate-800">
                    <div class="text-[10px] text-slate-400">X</div>
                    <div id="mpu-gx" class="text-indigo-300 font-semibold">{{ ($mpuDisp === true && $gx !== null) ? number_format((float)$gx, 4) : '--' }}</div>
                </div>
                <div class="rounded bg-slate-900/90 px-1.5 py-1 border border-slate-800">
                    <div class="text-[10px] text-slate-400">Y</div>
                    <div id="mpu-gy" class="text-indigo-300 font-semibold">{{ ($mpuDisp === true && $gy !== null) ? number_format((float)$gy, 4) : '--' }}</div>
                </div>
                <div class="rounded bg-slate-900/90 px-1.5 py-1 border border-slate-800">
                    <div class="text-[10px] text-slate-400">Z</div>
                    <div id="mpu-gz" class="text-indigo-300 font-semibold">{{ ($mpuDisp === true && $gz !== null) ? number_format((float)$gz, 4) : '--' }}</div>
                </div>
            </div>
        </div>

        {{-- Sensor SW-1801P --}}
        <div class="rounded-lg border border-slate-700/50 bg-slate-950/60 p-3">
            <div class="text-[11px] uppercase tracking-wider text-slate-400">Vibración SW-1801P</div>
            <div class="mt-1.5" id="sw1801p-badge">
                @if($vibDet)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-violet-500/20 text-violet-300 border border-violet-500/40">Vibración detectada</span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">Sin vibración</span>
                @endif
            </div>
            <div class="text-[11px] text-slate-400 mt-2">
                Gases: <span id="mpu-alerta-gases" class="{{ $alertaGas ? 'text-amber-300 font-semibold' : 'text-emerald-300' }}">{{ $alertaGas ? 'En alerta' : 'Normal' }}</span>
            </div>
        </div>
    </div>
</div>

<script>
window.esp32AlertBadgeHtml = function(tipoAlerta) {
    const map = {
        normal: { label: 'Normal', cls: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40' },
        alerta_gases: { label: 'Alerta de gases', cls: 'bg-amber-500/20 text-amber-300 border-amber-500/40' },
        alerta_vibracion: { label: 'Alerta de vibración', cls: 'bg-violet-500/20 text-violet-300 border-violet-500/40' },
        alerta_combinada: { label: 'Alerta combinada', cls: 'bg-rose-500/20 text-rose-300 border-rose-500/40' },
    };
    const meta = map[tipoAlerta] || map.normal;
    return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border ${meta.cls}">${meta.label}</span>`;
};

window.updateEsp32MpuSwCard = function(mpuSw) {
    if (!mpuSw) return;
    const fmt = (v) => (v !== null && v !== undefined && !isNaN(Number(v))) ? Number(v).toFixed(4) : '--';
    const mpuActive = mpuSw.mpu6050_disponible === true;

    const dispEl = document.getElementById('mpu-disponible-badge');
    if (dispEl) {
        if (mpuSw.mpu6050_disponible === true) {
            dispEl.innerHTML = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">Disponible</span>';
        } else if (mpuSw.mpu6050_disponible === false) {
            dispEl.innerHTML = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-500/20 text-amber-300 border border-amber-500/30">No disponible</span>';
        } else {
            dispEl.innerHTML = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-700/60 text-slate-300 border border-slate-600/40">Sin datos</span>';
        }
    }

    const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    setTxt('mpu-ax', mpuActive ? fmt(mpuSw.aceleracion_x_g) : '--');
    setTxt('mpu-ay', mpuActive ? fmt(mpuSw.aceleracion_y_g) : '--');
    setTxt('mpu-az', mpuActive ? fmt(mpuSw.aceleracion_z_g) : '--');
    setTxt('mpu-gx', mpuActive ? fmt(mpuSw.giroscopio_x_dps) : '--');
    setTxt('mpu-gy', mpuActive ? fmt(mpuSw.giroscopio_y_dps) : '--');
    setTxt('mpu-gz', mpuActive ? fmt(mpuSw.giroscopio_z_dps) : '--');
    setTxt('mpu-estado-dispositivo', mpuSw.estado_dispositivo || '--');

    const swEl = document.getElementById('sw1801p-badge');
    if (swEl) {
        if (mpuSw.vibracion_detectada === true) {
            swEl.innerHTML = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-violet-500/20 text-violet-300 border border-violet-500/40">Vibración detectada</span>';
        } else if (mpuSw.vibracion_detectada === false) {
            swEl.innerHTML = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">Sin vibración</span>';
        } else {
            swEl.innerHTML = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-700/60 text-slate-300 border border-slate-600/40">Sin datos</span>';
        }
    }

    const gasEl = document.getElementById('mpu-alerta-gases');
    if (gasEl) {
        gasEl.textContent = mpuSw.alerta_gases ? 'En alerta' : 'Normal';
        gasEl.className = mpuSw.alerta_gases ? 'text-amber-300 font-semibold' : 'text-emerald-300';
    }

    const overallEl = document.getElementById('mpu-sw-overall-badge');
    if (overallEl) {
        const wrapper = document.createElement('div');
        wrapper.innerHTML = window.esp32AlertBadgeHtml(mpuSw.tipo_alerta || 'normal');
        const span = wrapper.firstElementChild;
        if (span) {
            overallEl.className = span.className;
            overallEl.textContent = span.textContent;
        }
    }
};
</script>
