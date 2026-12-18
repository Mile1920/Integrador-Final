<!-- Contenedor de notificaciones centrado y de alta legibilidad -->
<div id="notification-container" class="notification-container" role="region" aria-live="polite" aria-label="Notificaciones del sistema">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show notification-alert" role="alert">
            <div class="notification-alert__icon">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="notification-alert__body">
                <strong class="notification-alert__title">Operación exitosa</strong>
                <div class="notification-alert__text">{{ session('success') }}</div>
            </div>
            <button type="button" class="notification-alert__close" data-dismiss="alert" aria-label="Cerrar notificación" onclick="this.closest('.notification-alert').remove()">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show notification-alert" role="alert">
            <div class="notification-alert__icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="notification-alert__body">
                <strong class="notification-alert__title">Error de validación o sistema</strong>
                <div class="notification-alert__text">{{ session('error') }}</div>
            </div>
            <button type="button" class="notification-alert__close" data-dismiss="alert" aria-label="Cerrar notificación" onclick="this.closest('.notification-alert').remove()">&times;</button>
        </div>
    @endif

    @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show notification-alert" role="alert">
            <div class="notification-alert__icon">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <div class="notification-alert__body">
                <strong class="notification-alert__title">Advertencia</strong>
                <div class="notification-alert__text">{{ session('warning') }}</div>
            </div>
            <button type="button" class="notification-alert__close" data-dismiss="alert" aria-label="Cerrar notificación" onclick="this.closest('.notification-alert').remove()">&times;</button>
        </div>
    @endif

    @if(session('info'))
        <div class="alert alert-info alert-dismissible fade show notification-alert" role="alert">
            <div class="notification-alert__icon">
                <i class="fas fa-info-circle"></i>
            </div>
            <div class="notification-alert__body">
                <strong class="notification-alert__title">Información</strong>
                <div class="notification-alert__text">{{ session('info') }}</div>
            </div>
            <button type="button" class="notification-alert__close" data-dismiss="alert" aria-label="Cerrar notificación" onclick="this.closest('.notification-alert').remove()">&times;</button>
        </div>
    @endif

    @if(isset($errors) && $errors->any())
        <div class="alert alert-danger alert-dismissible fade show notification-alert" role="alert" data-duration="8000">
            <div class="notification-alert__icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="notification-alert__body">
                <strong class="notification-alert__title">Revisa los datos del formulario</strong>
                <ul class="notification-alert__list">
                    @foreach($errors->all() as $errorMsg)
                        <li>{{ $errorMsg }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="notification-alert__close" data-dismiss="alert" aria-label="Cerrar notificación" onclick="this.closest('.notification-alert').remove()">&times;</button>
        </div>
    @endif
</div>

<style>
.notification-container {
    position: fixed !important;
    top: 22px !important;
    left: 50% !important;
    right: auto !important;
    transform: translateX(-50%) !important;
    z-index: 99999 !important;
    width: min(92vw, 560px) !important;
    max-width: 560px !important;
    display: flex;
    flex-direction: column;
    gap: 10px;
    pointer-events: none;
}

.notification-alert {
    pointer-events: auto;
    display: flex !important;
    align-items: flex-start;
    gap: 14px;
    margin: 0 !important;
    padding: 15px 18px !important;
    border-radius: 14px !important;
    background: var(--card, #121B2E) !important;
    color: var(--texto, #E6EDF7) !important;
    border: 2px solid var(--borde, #1F2A44) !important;
    border-left-width: 7px !important;
    box-shadow: 0 20px 48px rgba(0, 0, 0, 0.65), 0 0 0 1px rgba(255, 255, 255, 0.06) !important;
    animation: notifyCenterIn 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    font-size: 0.96rem !important;
    line-height: 1.45 !important;
    backdrop-filter: none !important;
    opacity: 1 !important;
}

body.light-edition .notification-alert {
    background: var(--blanco, #FFFFFF) !important;
    color: var(--texto, #0B1220) !important;
    box-shadow: 0 18px 42px rgba(11, 18, 32, 0.25), 0 0 0 1px rgba(11, 18, 32, 0.08) !important;
}

.notification-alert.alert-success {
    border-color: var(--verde, #22C55E) !important;
    border-left-color: var(--verde, #22C55E) !important;
}

.notification-alert.alert-danger {
    border-color: var(--rojo, #EF4444) !important;
    border-left-color: var(--rojo, #EF4444) !important;
}

.notification-alert.alert-warning {
    border-color: var(--amarillo, #F59E0B) !important;
    border-left-color: var(--amarillo, #F59E0B) !important;
}

.notification-alert.alert-info {
    border-color: var(--cian, #22D3EE) !important;
    border-left-color: var(--cian, #22D3EE) !important;
}

.notification-alert__icon {
    flex-shrink: 0;
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-top: 1px;
}

.notification-alert.alert-success .notification-alert__icon {
    background: color-mix(in srgb, var(--verde, #22C55E) 20%, transparent);
    color: var(--verde, #22C55E);
}

.notification-alert.alert-danger .notification-alert__icon {
    background: color-mix(in srgb, var(--rojo, #EF4444) 22%, transparent);
    color: var(--rojo, #EF4444);
}

.notification-alert.alert-warning .notification-alert__icon {
    background: color-mix(in srgb, var(--amarillo, #F59E0B) 22%, transparent);
    color: var(--amarillo, #F59E0B);
}

.notification-alert.alert-info .notification-alert__icon {
    background: color-mix(in srgb, var(--cian, #22D3EE) 22%, transparent);
    color: var(--cian, #22D3EE);
}

.notification-alert__icon i {
    margin: 0 !important;
    width: 20px !important;
    height: 20px !important;
}

.notification-alert__body {
    flex: 1;
    min-width: 0;
}

.notification-alert__title {
    display: block;
    font-weight: 700 !important;
    font-size: 1rem !important;
    margin-bottom: 3px;
    color: var(--texto, #E6EDF7) !important;
    letter-spacing: 0.01em;
}

body.light-edition .notification-alert__title {
    color: var(--texto, #0B1220) !important;
}

.notification-alert__text {
    color: var(--texto, #E6EDF7) !important;
    font-weight: 500;
    word-break: break-word;
}

body.light-edition .notification-alert__text {
    color: var(--texto, #0B1220) !important;
}

.notification-alert__list {
    margin: 4px 0 0 0;
    padding-left: 18px;
    color: var(--texto, #E6EDF7) !important;
    font-weight: 500;
}

body.light-edition .notification-alert__list {
    color: var(--texto, #0B1220) !important;
}

.notification-alert__list li + li {
    margin-top: 3px;
}

.notification-alert__close {
    flex-shrink: 0;
    width: 30px;
    height: 30px;
    border-radius: 8px;
    border: 1px solid var(--borde, #1F2A44);
    background: transparent;
    color: var(--texto, #E6EDF7);
    font-size: 1.25rem;
    line-height: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    padding: 0;
    transition: background 0.15s ease, color 0.15s ease;
}

body.light-edition .notification-alert__close {
    color: var(--texto, #0B1220);
    border-color: var(--borde, #E2E8F0);
}

.notification-alert__close:hover {
    background: var(--carmesi, #C4305A);
    border-color: var(--carmesi, #C4305A);
    color: var(--blanco, #FFFFFF);
}

@keyframes notifyCenterIn {
    from {
        transform: translateY(-20px) scale(0.96);
        opacity: 0;
    }
    to {
        transform: translateY(0) scale(1);
        opacity: 1;
    }
}

@keyframes notifyCenterOut {
    from {
        transform: translateY(0) scale(1);
        opacity: 1;
    }
    to {
        transform: translateY(-16px) scale(0.96);
        opacity: 0;
    }
}

@media (max-width: 768px) {
    .notification-container {
        top: 14px !important;
        width: calc(100vw - 24px) !important;
        max-width: none !important;
    }

    .notification-alert {
        padding: 13px 14px !important;
        font-size: 0.9rem !important;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('#notification-container .notification-alert');

    alerts.forEach(function(alert, index) {
        const baseDuration = parseInt(alert.getAttribute('data-duration') || '5500', 10);
        const delay = baseDuration + (index * 600);

        setTimeout(function() {
            if (alert && alert.parentNode) {
                alert.style.animation = 'notifyCenterOut 0.35s ease-in forwards';
                setTimeout(function() {
                    if (alert && alert.parentNode) {
                        alert.remove();
                    }
                }, 340);
            }
        }, delay);
    });
});
</script>
