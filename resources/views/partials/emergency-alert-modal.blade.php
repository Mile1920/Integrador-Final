<!-- Audio de Alarma Real del Sistema (fijo, volumen máximo, sin controles de usuario) -->
<audio id="industrialAlarmAudio" src="{{ asset('audio/alarma-mina.mp3') }}" preload="auto" loop style="display:none;"></audio>

<!-- Modal de Activación Obligatoria del Sistema de Alarmas Sonoras -->
<div id="alarmActivationOverlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.78); backdrop-filter:blur(4px); z-index:99998; justify-content:center; align-items:center;">
    <div style="background:#151c2c; color:#f1f5f9; border:2px solid #f59e0b; border-radius:12px; max-width:440px; width:92%; padding:24px; text-align:center; box-shadow:0 20px 50px rgba(0,0,0,0.6);">
        <div style="font-size:2.4rem; color:#f59e0b; margin-bottom:10px;">
            <i class="material-icons" style="font-size:42px;">notifications_active</i>
        </div>
        <h5 id="alarmActivationTitle" style="font-weight:800; letter-spacing:0.4px; margin-bottom:10px; color:#fff;">ACTIVACIÓN DEL SISTEMA DE ALARMAS</h5>
        <p id="alarmActivationDesc" style="font-size:0.9rem; color:#cbd5e1; margin-bottom:18px;">
            Para garantizar la recepción de alertas durante el monitoreo, debe habilitarse el sistema de audio.
        </p>
        <button type="button" id="btnIniciarAlarmas" class="btn btn-warning font-weight-bold px-4 py-2" style="border-radius:8px; color:#111827;">
            INICIAR SISTEMA DE ALARMAS
        </button>
    </div>
</div>

<!-- Modal de Alerta Crítica Global -->
<div id="emergencyOverlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.85); z-index:99999; justify-content:center; align-items:center;">
    <div id="emergencyBox" style="background:#1a0000; border:3px solid #ff0000; border-radius:12px; max-width:460px; width:92%; box-shadow:0 0 50px rgba(255,0,0,0.5);">
        <div style="background:#cc0000; color:#fff; padding:10px 14px; border-radius:9px 9px 0 0; text-align:center;">
            <div style="font-size:1.8rem;">⚠️</div>
            <div style="font-weight:900; text-transform:uppercase; font-size:1rem;">Alerta Global de Monitoreo</div>
        </div>
        <div style="padding:12px 14px; color:#fff; max-height:320px; overflow-y:auto;" id="emergencyContent"></div>
        <div style="padding:8px 14px; border-top:2px solid #cc0000; display:flex; justify-content:space-between; align-items:center; gap:8px;">
            <small style="color:#aaa;" id="emergencyCount"></small>
            <div style="display:flex; gap:8px;">
                <a href="{{ route('alerts.index') }}" style="background:#333; color:#fff; text-decoration:none; padding:4px 12px; border-radius:4px; font-size:0.82rem;">Ver Alertas</a>
                <button onclick="cerrarOverlay()" style="background:#cc0000; color:#fff; border:none; padding:4px 16px; border-radius:4px; font-weight:bold; font-size:0.85rem; cursor:pointer;">Entendido</button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var SOUND_ACK_KEY = 'mina_porco_alarm_initialized';
    var ANNOUNCED_KEY = 'mina_porco_announced_alerts';
    var ultimoId = {{ $ultimoIdAlerta ?? 0 }};
    var pollTimer = null;
    var stopTimeout = null;
    var isFetching = false;
    var audioUnlockedThisPage = false;
    var pendingAlarmPlayback = false;
    var pendingAlarmDuration = 0;

    var audioEl = document.getElementById('industrialAlarmAudio');
    var overlay = document.getElementById('emergencyOverlay');
    var content = document.getElementById('emergencyContent');
    var countEl = document.getElementById('emergencyCount');
    var activationOverlay = document.getElementById('alarmActivationOverlay');
    var btnIniciar = document.getElementById('btnIniciarAlarmas');

    function wasInitiallyActivated() {
        try { return sessionStorage.getItem(SOUND_ACK_KEY) === '1'; } catch (e) { return false; }
    }

    function markActivated() {
        try { sessionStorage.setItem(SOUND_ACK_KEY, '1'); } catch (e) {}
    }

    function getAnnouncedMap() {
        try {
            var raw = sessionStorage.getItem(ANNOUNCED_KEY);
            return raw ? JSON.parse(raw) : {};
        } catch (e) { return {}; }
    }

    function saveAnnouncedMap(map) {
        try { sessionStorage.setItem(ANNOUNCED_KEY, JSON.stringify(map)); } catch (e) {}
    }

    function unlockAudioOnGesture() {
        if (!audioEl || audioUnlockedThisPage) return;
        if (pendingAlarmPlayback) {
            pendingAlarmPlayback = false;
            reproducirSirenaIndustrial(pendingAlarmDuration);
            return;
        }
        audioEl.volume = 1.0;
        var prevMuted = audioEl.muted;
        audioEl.muted = true;
        var p = audioEl.play();
        if (p && typeof p.then === 'function') {
            p.then(function() {
                audioUnlockedThisPage = true;
                if (pendingAlarmPlayback) {
                    pendingAlarmPlayback = false;
                    reproducirSirenaIndustrial(pendingAlarmDuration);
                } else {
                    audioEl.pause();
                    audioEl.currentTime = 0;
                    audioEl.muted = prevMuted;
                }
            }).catch(function() {
                audioEl.muted = prevMuted;
            });
        }
    }

    function activarSistemaAudio() {
        if (!audioEl) {
            if (activationOverlay) activationOverlay.style.display = 'none';
            return;
        }
        audioEl.volume = 1.0;
        audioEl.muted = false;
        audioEl.currentTime = 0;
        var p = audioEl.play();
        if (p && typeof p.then === 'function') {
            p.then(function() {
                // Breve verificación de desbloqueo y pausa inmediata
                setTimeout(function() {
                    if (overlay && overlay.style.display !== 'flex') {
                        audioEl.pause();
                        audioEl.currentTime = 0;
                    }
                }, 120);
                audioUnlockedThisPage = true;
                markActivated();
                if (activationOverlay) activationOverlay.style.display = 'none';
            }).catch(function() {
                mostrarAvisoBloqueo();
            });
        } else {
            audioUnlockedThisPage = true;
            markActivated();
            if (activationOverlay) activationOverlay.style.display = 'none';
        }
    }

    function mostrarAvisoBloqueo() {
        var titleEl = document.getElementById('alarmActivationTitle');
        var descEl = document.getElementById('alarmActivationDesc');
        if (titleEl) titleEl.textContent = 'AUDIO BLOQUEADO POR EL NAVEGADOR';
        if (descEl) descEl.textContent = 'El navegador bloqueó la reproducción automática tras cambiar de página. Haz clic en "INICIAR SISTEMA DE ALARMAS" para habilitar la sirena industrial.';
        if (activationOverlay) activationOverlay.style.display = 'flex';
    }

    if (btnIniciar) {
        btnIniciar.addEventListener('click', activarSistemaAudio);
    }

    // Desbloquear automáticamente en segundo plano en la primera interacción sin pedir permiso
    function resumeOnFirstInteraction() {
        if (pendingAlarmPlayback) {
            pendingAlarmPlayback = false;
            reproducirSirenaIndustrial(pendingAlarmDuration);
            return;
        }
        if (!audioUnlockedThisPage) {
            unlockAudioOnGesture();
        }
    }
    document.addEventListener('click', resumeOnFirstInteraction, { passive: true });
    document.addEventListener('keydown', resumeOnFirstInteraction, { passive: true });
    document.addEventListener('touchstart', resumeOnFirstInteraction, { passive: true });
    document.addEventListener('pointerdown', resumeOnFirstInteraction, { passive: true });

    function reproducirSirenaIndustrial(duracionMs) {
        if (!audioEl) return;
        pararSonido();
        audioEl.volume = 1.0;
        audioEl.muted = false;
        audioEl.loop = true;
        audioEl.currentTime = 0;

        var p = audioEl.play();
        if (p && typeof p.then === 'function') {
            p.then(function() {
                audioUnlockedThisPage = true;
                pendingAlarmPlayback = false;
            }).catch(function() {
                // Si el navegador aún bloquea el autoplay antes del primer gesto, queda en espera automática
                pendingAlarmPlayback = true;
                pendingAlarmDuration = duracionMs || 0;
            });
        }

        if (duracionMs && duracionMs > 0) {
            stopTimeout = setTimeout(function() {
                if (!overlay || overlay.style.display !== 'flex') {
                    pararSonido();
                }
            }, duracionMs);
        }
    }

    function pararSonido() {
        if (stopTimeout) {
            clearTimeout(stopTimeout);
            stopTimeout = null;
        }
        if (audioEl) {
            try {
                audioEl.pause();
                audioEl.currentTime = 0;
            } catch (e) {}
        }
    }

    function badge(n) {
        var b = document.getElementById('alertBadge');
        if (!b) return;
        b.textContent = n > 0 ? n : '';
        b.style.display = n > 0 ? 'inline' : 'none';
    }

    function renderBellList(recientes) {
        var listEl = document.getElementById('globalAlertsList');
        if (!listEl) return;
        if (!recientes || recientes.length === 0) {
            listEl.innerHTML = '<div class="px-3 py-3 text-center text-muted" style="font-size: 0.82rem;">Sin alertas recientes</div>';
            return;
        }
        listEl.innerHTML = recientes.map(function(a) {
            var sevBadge = a.nivel === 'critico' ? 'badge-danger' : (a.nivel === 'alto' ? 'badge-warning' : 'badge-info');
            var estText = a.estado === 'resuelta' ? 'Resuelta' : (a.leida ? 'Leída' : 'Pendiente');
            var estClass = a.estado === 'resuelta' ? 'text-success' : (a.leida ? 'text-muted' : 'text-danger font-weight-bold');
            return '<a href="{{ route("alerts.index") }}" class="dropdown-item px-3 py-2 border-bottom" style="white-space: normal;">'
                + '<div class="d-flex justify-content-between align-items-center mb-1">'
                + '  <span class="badge ' + sevBadge + '">' + escaparHtml(String(a.nivel || '').toUpperCase()) + '</span>'
                + '  <small class="' + estClass + '">' + escaparHtml(estText) + '</small>'
                + '</div>'
                + '<div style="font-size: 0.8rem; font-weight: 600;">' + escaparHtml(a.sensor_nombre || a.origen) + ' — ' + escaparHtml(a.area) + '</div>'
                + '<div style="font-size: 0.76rem;" class="text-muted">' + escaparHtml(a.mensaje) + '</div>'
                + '<small class="text-muted">' + escaparHtml(fecha(a.fecha)) + '</small>'
                + '</a>';
        }).join('');
    }

    function processIncomingAlerts(lista, isInitial) {
        var announced = getAnnouncedMap();
        var toNotify = [];
        var criticalToModal = [];
        var highestSound = null;

        lista.forEach(function(a) {
            var key = String(a.id);
            var prevSev = announced[key];
            var isNewOrEscalated = (!prevSev) || (prevSev !== 'critico' && a.nivel === 'critico');
            var shouldAlertOnInitial = isInitial && !a.leida;

            if ((isNewOrEscalated && (!isInitial || !a.leida)) || shouldAlertOnInitial) {
                announced[key] = a.nivel;
                toNotify.push(a);
                if (a.nivel === 'critico' || a.nivel === 'alto') {
                    criticalToModal.push(a);
                }
                if (a.nivel === 'critico') {
                    highestSound = 'critico';
                } else if (highestSound !== 'critico') {
                    highestSound = 'alto';
                }
            } else if (!prevSev && isInitial && a.leida) {
                announced[key] = a.nivel;
            }
        });

        saveAnnouncedMap(announced);

        if (toNotify.length > 0 && typeof window.showWarning === 'function') {
            var first = toNotify[0];
            var msg = (first.sensor_nombre || first.origen) + ' (' + (first.area || 'Mina') + '): ' + first.mensaje;
            if (first.nivel === 'critico' && typeof window.showError === 'function') {
                window.showError(msg, 7000);
            } else {
                window.showWarning(msg, 6000);
            }
        }

        if (criticalToModal.length > 0 && overlay) {
            mostrar(criticalToModal);
        }

        if (highestSound === 'critico') {
            // Alerta crítica: sirena continua hasta cerrar el modal (o 25s máximo)
            reproducirSirenaIndustrial(25000);
        } else if (highestSound === 'alto') {
            // Alerta / Advertencia: reproducir alarma hasta cerrar el modal (o 12s máximo)
            reproducirSirenaIndustrial(12000);
        }
    }

    function fetchGlobalAlerts(isInitial) {
        if (isFetching || (!isInitial && document.hidden)) return;
        isFetching = true;

        var baseUltimasUrl = @json(route('api.alertas.ultimas'));
        var url = isInitial
            ? (baseUltimasUrl + '?desde_id=0')
            : (baseUltimasUrl + '?desde_id=' + ultimoId);

        fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function(r) {
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function(data) {
                if (typeof data.no_leidas_count === 'number') {
                    badge(data.no_leidas_count);
                } else if (typeof data.activas_count === 'number') {
                    badge(data.activas_count);
                }
                if (Array.isArray(data.recientes)) {
                    renderBellList(data.recientes);
                }
                if (data.ultimo_id && data.ultimo_id > ultimoId) {
                    ultimoId = data.ultimo_id;
                }
                if (Array.isArray(data.alertas) && data.alertas.length > 0) {
                    processIncomingAlerts(data.alertas, isInitial);
                }
            })
            .catch(function() {})
            .finally(function() { isFetching = false; });
    }

    function mostrar(alertas) {
        if (!overlay || !content || !countEl) return;
        var html = '';
        alertas.forEach(function(a) {
            html += '<div style="background:rgba(255,0,0,0.12); border-left:4px solid #ff0000; padding:8px 10px; margin-bottom:6px; border-radius:4px; font-size:0.85rem;">';
            html += '  <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:8px;">';
            html += '    <div style="flex:1;">';
            html += '      <strong>' + escaparHtml(a.sensor_nombre || a.origen) + '</strong> · <small style="color:#ffaaaa;">' + escaparHtml(a.area || 'Mina Subterránea') + '</small><br>';
            html += '      <span>' + escaparHtml(a.mensaje) + '</span><br>';
            html += '      <small style="color:#aaa;">' + escaparHtml(fecha(a.fecha)) + '</small>';
            html += '    </div>';
            html += '    <span style="background:#cc0000; color:#fff; font-size:0.7rem; padding:2px 8px; border-radius:3px;">' + escaparHtml(String(a.nivel || 'critico').toUpperCase()) + '</span>';
            html += '  </div>';
            html += '</div>';
        });
        content.innerHTML = html;
        countEl.textContent = alertas.length + ' alerta(s) crítica(s)';
        overlay.style.display = 'flex';
    }

    window.fetchGlobalAlertsNow = function() {
        fetchGlobalAlerts(false);
    };

    window.marcarAlertasLeidasGlobal = function() {
        fetch(@json(route('api.alertas.marcar-leidas')), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': (document.querySelector('meta[name=csrf-token]') || {}).getAttribute('content') || ''
            }
        }).then(function() {
            badge(0);
            fetchGlobalAlerts(true);
        }).catch(function() {});
    };

    window.cerrarOverlay = function() {
        if (overlay) overlay.style.display = 'none';
        pararSonido();
        window.marcarAlertasLeidasGlobal();
    };

    function fecha(f) {
        try {
            var d = new Date(f);
            return ('0'+d.getDate()).slice(-2)+'/'+('0'+(d.getMonth()+1)).slice(-2)+'/'+d.getFullYear()+' '+('0'+d.getHours()).slice(-2)+':'+('0'+d.getMinutes()).slice(-2)+':'+('0'+d.getSeconds()).slice(-2);
        } catch(e) { return f; }
    }

    function escaparHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function(character) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[character];
        });
    }

    function init() {
        markActivated();
        if (activationOverlay) activationOverlay.style.display = 'none';
        unlockAudioOnGesture();
        fetchGlobalAlerts(true);
        pollTimer = setInterval(function() { fetchGlobalAlerts(false); }, 1000);
    }

    document.addEventListener('visibilitychange', function() {
        if (!document.hidden) fetchGlobalAlerts(false);
    });

    window.addEventListener('beforeunload', function() {
        if (pollTimer) clearInterval(pollTimer);
        pararSonido();
    });

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
    else init();
})();
</script>
