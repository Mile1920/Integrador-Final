<div class="row mb-3">
    <div class="col-lg-6 col-md-12 mb-3 mb-lg-0">
        <div class="p-3 border rounded h-100" style="background: rgba(15, 23, 42, 0.45); border-color: rgba(148, 163, 184, 0.25) !important;">
            <div class="d-flex justify-content-between align-items-start flex-wrap mb-2" style="gap: 6px;">
                <div>
                    <h6 class="mb-0 font-weight-bold" style="color: #38bdf8;">Monitoreo de monóxido de carbono (MQ-7)</h6>
                    <small class="text-muted">Lecturas ADC reales · Adv: &gt;2200 ADC · Peligro: &gt;2600 ADC</small>
                </div>
                <div class="text-right" style="font-size: 0.78rem;">
                    <div>Actual: <strong id="mq7ChartActual">- ADC</strong></div>
                    <small class="text-muted">Mín: <span id="mq7ChartMin">-</span> · Máx: <span id="mq7ChartMax">-</span></small>
                </div>
            </div>
            <div style="position: relative; width: 100%; height: 190px;">
                <canvas id="esp32ChartMq7" style="width: 100%; height: 100%; display: block;"></canvas>
                <div id="mq7Tooltip" style="display:none; position:absolute; pointer-events:none; background:rgba(15,23,42,0.95); color:#f8fafc; border:1px solid #38bdf8; border-radius:6px; padding:6px 9px; font-size:0.75rem; z-index:20; white-space:nowrap;"></div>
            </div>
        </div>
    </div>

    <div class="col-lg-6 col-md-12">
        <div class="p-3 border rounded h-100" style="background: rgba(15, 23, 42, 0.45); border-color: rgba(148, 163, 184, 0.25) !important;">
            <div class="d-flex justify-content-between align-items-start flex-wrap mb-2" style="gap: 6px;">
                <div>
                    <h6 class="mb-0 font-weight-bold" style="color: #34d399;">Monitoreo de calidad del aire (MQ-135)</h6>
                    <small class="text-muted">Lecturas ADC reales · Adv: &gt;2850 ADC · Peligro: &gt;3200 ADC</small>
                </div>
                <div class="text-right" style="font-size: 0.78rem;">
                    <div>Actual: <strong id="mq135ChartActual">- ADC</strong></div>
                    <small class="text-muted">Mín: <span id="mq135ChartMin">-</span> · Máx: <span id="mq135ChartMax">-</span></small>
                </div>
            </div>
            <div style="position: relative; width: 100%; height: 190px;">
                <canvas id="esp32ChartMq135" style="width: 100%; height: 100%; display: block;"></canvas>
                <div id="mq135Tooltip" style="display:none; position:absolute; pointer-events:none; background:rgba(15,23,42,0.95); color:#f8fafc; border:1px solid #34d399; border-radius:6px; padding:6px 9px; font-size:0.75rem; z-index:20; white-space:nowrap;"></div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    const configs = {
        mq7: {
            canvasId: 'esp32ChartMq7',
            tooltipId: 'mq7Tooltip',
            actualId: 'mq7ChartActual',
            minId: 'mq7ChartMin',
            maxId: 'mq7ChartMax',
            key: 'mq7_co',
            color: '#38bdf8',
            fill: 'rgba(56, 189, 248, 0.14)',
            warn: 2200,
            danger: 2600,
            coords: []
        },
        mq135: {
            canvasId: 'esp32ChartMq135',
            tooltipId: 'mq135Tooltip',
            actualId: 'mq135ChartActual',
            minId: 'mq135ChartMin',
            maxId: 'mq135ChartMax',
            key: 'mq135_aire',
            color: '#34d399',
            fill: 'rgba(52, 211, 153, 0.14)',
            warn: 2850,
            danger: 3200,
            coords: []
        }
    };

    let currentSeries = [];

    function renderSingleChart(cfg, data) {
        const canvas = document.getElementById(cfg.canvasId);
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        const dpr = window.devicePixelRatio || 1;
        const rect = canvas.getBoundingClientRect();
        const width = Math.max(260, rect.width || 420);
        const height = 190;

        if (canvas.width !== Math.floor(width * dpr) || canvas.height !== Math.floor(height * dpr)) {
            canvas.width = Math.floor(width * dpr);
            canvas.height = Math.floor(height * dpr);
        }
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        ctx.clearRect(0, 0, width, height);

        const vals = data.map(p => Number(p[cfg.key] ?? 0));
        const actualEl = document.getElementById(cfg.actualId);
        const minEl = document.getElementById(cfg.minId);
        const maxEl = document.getElementById(cfg.maxId);

        if (vals.length === 0) {
            if (actualEl) actualEl.textContent = '- ADC';
            if (minEl) minEl.textContent = '-';
            if (maxEl) maxEl.textContent = '-';
            ctx.fillStyle = '#94a3b8';
            ctx.font = '12px sans-serif';
            ctx.fillText('Esperando lecturas...', 20, height / 2);
            cfg.coords = [];
            return;
        }

        const minVal = Math.min(...vals);
        const maxVal = Math.max(...vals);
        const actualVal = vals[vals.length - 1];

        if (actualEl) actualEl.textContent = actualVal + ' ADC';
        if (minEl) minEl.textContent = minVal + ' ADC';
        if (maxEl) maxEl.textContent = maxVal + ' ADC';

        // Escala vertical independiente ajustada al rango real de este sensor
        const span = Math.max(20, maxVal - minVal);
        const padVal = Math.max(10, Math.ceil(span * 0.25));
        const yMin = Math.max(0, minVal - padVal);
        const yMax = Math.min(4095, maxVal + padVal);
        const yRange = Math.max(1, yMax - yMin);

        const pad = { top: 14, right: 16, bottom: 26, left: 46 };
        const plotW = width - pad.left - pad.right;
        const plotH = height - pad.top - pad.bottom;

        // Rejilla horizontal
        ctx.strokeStyle = 'rgba(148, 163, 184, 0.18)';
        ctx.lineWidth = 1;
        ctx.fillStyle = '#94a3b8';
        ctx.font = '10px sans-serif';
        for (let i = 0; i <= 4; i++) {
            const valTick = Math.round(yMin + (yRange * i) / 4);
            const y = pad.top + plotH - (plotH * i) / 4;
            ctx.beginPath();
            ctx.moveTo(pad.left, y);
            ctx.lineTo(width - pad.right, y);
            ctx.stroke();
            ctx.fillText(String(valTick), 4, y + 3);
        }

        // Líneas de referencia de umbral si caen dentro de la escala visible
        [
            { val: cfg.warn, color: '#f59e0b', label: 'Adv ' + cfg.warn },
            { val: cfg.danger, color: '#ef4444', label: 'Pel ' + cfg.danger }
        ].forEach(ref => {
            if (ref.val >= yMin && ref.val <= yMax) {
                const ry = pad.top + plotH - ((ref.val - yMin) / yRange) * plotH;
                ctx.save();
                ctx.setLineDash([4, 4]);
                ctx.strokeStyle = ref.color;
                ctx.beginPath();
                ctx.moveTo(pad.left, ry);
                ctx.lineTo(width - pad.right, ry);
                ctx.stroke();
                ctx.restore();
                ctx.fillStyle = ref.color;
                ctx.fillText(ref.label, width - pad.right - 48, Math.max(12, ry - 4));
            }
        });

        const coords = data.map((pt, idx) => {
            const x = data.length === 1
                ? pad.left + plotW / 2
                : pad.left + (idx / (data.length - 1)) * plotW;
            const v = Number(pt[cfg.key] ?? 0);
            const y = pad.top + plotH - ((v - yMin) / yRange) * plotH;
            return { x, y, v, fecha: pt.fecha || pt.hora || '', hora: pt.hora || '' };
        });
        cfg.coords = coords;

        // Área bajo la curva
        ctx.fillStyle = cfg.fill;
        ctx.beginPath();
        coords.forEach((c, idx) => {
            if (idx === 0) ctx.moveTo(c.x, c.y);
            else ctx.lineTo(c.x, c.y);
        });
        ctx.lineTo(coords[coords.length - 1].x, pad.top + plotH);
        ctx.lineTo(coords[0].x, pad.top + plotH);
        ctx.closePath();
        ctx.fill();

        // Línea principal
        ctx.strokeStyle = cfg.color;
        ctx.lineWidth = 2.2;
        ctx.beginPath();
        coords.forEach((c, idx) => {
            if (idx === 0) ctx.moveTo(c.x, c.y);
            else ctx.lineTo(c.x, c.y);
        });
        ctx.stroke();

        // Puntos visibles
        coords.forEach(c => {
            ctx.fillStyle = c.v > cfg.danger ? '#ef4444' : (c.v > cfg.warn ? '#f59e0b' : cfg.color);
            ctx.beginPath();
            ctx.arc(c.x, c.y, 3.2, 0, Math.PI * 2);
            ctx.fill();
        });

        // Etiquetas de tiempo en eje X
        ctx.fillStyle = '#94a3b8';
        ctx.font = '10px sans-serif';
        ctx.fillText(coords[0].hora, pad.left, height - 6);
        if (coords.length > 1) {
            const lastLbl = coords[coords.length - 1].hora;
            ctx.fillText(lastLbl, width - pad.right - ctx.measureText(lastLbl).width, height - 6);
        }
    }

    function bindTooltip(cfg) {
        const canvas = document.getElementById(cfg.canvasId);
        const tip = document.getElementById(cfg.tooltipId);
        if (!canvas || !tip || canvas.dataset.tipBound) return;
        canvas.dataset.tipBound = '1';

        canvas.addEventListener('mousemove', function(e) {
            if (!cfg.coords.length) { tip.style.display = 'none'; return; }
            const rect = canvas.getBoundingClientRect();
            const mx = e.clientX - rect.left;
            let nearest = cfg.coords[0];
            let bestDist = Math.abs(mx - nearest.x);
            for (let i = 1; i < cfg.coords.length; i++) {
                const d = Math.abs(mx - cfg.coords[i].x);
                if (d < bestDist) { bestDist = d; nearest = cfg.coords[i]; }
            }
            if (bestDist > 26) { tip.style.display = 'none'; return; }
            tip.innerHTML = '<strong>' + nearest.v + ' ADC</strong><br><span style="color:#94a3b8;">' + nearest.fecha + '</span>';
            tip.style.left = Math.min(rect.width - 130, Math.max(8, nearest.x + 8)) + 'px';
            tip.style.top = Math.max(6, nearest.y - 42) + 'px';
            tip.style.display = 'block';
        });

        canvas.addEventListener('mouseleave', function() {
            tip.style.display = 'none';
        });
    }

    window.updateEsp32DualCharts = function(points) {
        currentSeries = Array.isArray(points) ? points : [];
        bindTooltip(configs.mq7);
        bindTooltip(configs.mq135);
        renderSingleChart(configs.mq7, currentSeries);
        renderSingleChart(configs.mq135, currentSeries);
    };

    window.addEventListener('resize', function() {
        renderSingleChart(configs.mq7, currentSeries);
        renderSingleChart(configs.mq135, currentSeries);
    });
})();
</script>
