<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mina Porco | @yield('title', 'Dashboard')</title>

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Estado del sidebar (se aplica antes de pintar para evitar parpadeos) -->
    <script>
        (function () {
            try {
                var stored = localStorage.getItem('mina-porco-sidebar');
                if (stored === 'mini' && window.matchMedia('(min-width: 992px)').matches) {
                    document.documentElement.classList.add('sidebar-mini');
                }
            } catch (e) {}
        })();
    </script>

    <!-- Fonts & Icons -->
    <link href="{{ asset('css/fonts.css') }}" rel="stylesheet">

    <!-- Material Dashboard CSS -->
    <link href="{{ asset('assets/css/material-dashboard.css?v=2.1.0') }}" rel="stylesheet">

    <!-- Tu CSS personalizado -->
    <link href="{{ asset('css/fonts.css') }}" rel="stylesheet">
    <link href="{{ asset('css/design-tokens.css?v=3.0') }}" rel="stylesheet">
    <link href="{{ asset('css/style.css?v=3.0') }}" rel="stylesheet">
    <link href="{{ asset('css/sidebar-redesign.css?v=3.3') }}" rel="stylesheet">
    <link href="{{ asset('css/ui-components.css?v=3.0') }}" rel="stylesheet">
    <link href="{{ asset('css/mina-porco-theme.css?v=3.0') }}" rel="stylesheet">
    <link href="{{ asset('css/porco-theme.css?v=3.0') }}" rel="stylesheet">
    <link href="{{ asset('css/icons-local.css?v=3.1') }}" rel="stylesheet">
    <link href="{{ asset('css/vino-azul-final.css?v=3.4') }}" rel="stylesheet">

    @stack('styles')
</head>
<body class="{{ session('theme', 'dark-edition') }}" id="appBody">
    <div class="wrapper">

        <!-- SIDEBAR MATERIAL DARK -->
        @include('layouts.material-sidebar')

        <div class="main-panel main-app">

            <!-- NAVBAR SUPERIOR -->
            <nav class="navbar navbar-expand-lg navbar-transparent navbar-absolute fixed-top">
                <div class="container-fluid">
                    <div class="navbar-wrapper">
                        <button class="sidebar-toggle-btn" id="sidebarToggle" type="button"
                                aria-controls="sidebarMenu" aria-expanded="true" aria-label="Mostrar u ocultar el menú">
                            <span class="sr-only">Mostrar u ocultar el menú</span>
                            <span class="sidebar-toggle-bar"></span>
                            <span class="sidebar-toggle-bar"></span>
                            <span class="sidebar-toggle-bar"></span>
                        </button>
                        <a class="navbar-brand" href="javascript:;">@yield('title')</a>
                    </div>
                    <div class="collapse navbar-collapse justify-content-end">
                        <ul class="navbar-nav">
                            <!-- Panel Global de Notificaciones (Campana) -->
                            <li class="nav-item dropdown d-flex align-items-center me-3">
                                <a class="nav-link dropdown-toggle" href="#" id="alertsBellDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Notificaciones y alertas globales" style="position:relative; cursor:pointer;">
                                    <i class="material-icons" style="font-size: 24px; vertical-align: middle;">notifications</i>
                                    <span id="alertBadge" class="badge badge-danger" style="position:absolute; top:2px; right:2px; font-size:0.65rem; min-width:18px; height:18px; line-height:12px; border-radius:50%; display:none;">0</span>
                                </a>
                                <div class="dropdown-menu dropdown-menu-right p-0" aria-labelledby="alertsBellDropdown" style="min-width: 340px; max-width: 92vw; z-index: 1050;">
                                    <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
                                        <strong style="font-size: 0.85rem;">Notificaciones de Riesgo</strong>
                                    </div>
                                    <div id="globalAlertsList" style="max-height: 290px; overflow-y: auto;">
                                        <div class="px-3 py-3 text-center text-muted" style="font-size: 0.82rem;">Sin alertas recientes</div>
                                    </div>
                                    <div class="px-3 py-2 border-top d-flex justify-content-between align-items-center">
                                        <a href="{{ route('alerts.index') }}" class="text-primary font-weight-bold" style="font-size: 0.8rem;">Ver Centro de Alertas</a>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-muted" onclick="window.marcarAlertasLeidasGlobal && window.marcarAlertasLeidasGlobal()" style="font-size: 0.75rem;">Marcar leídas</button>
                                    </div>
                                </div>
                            </li>
                            <li class="nav-item d-flex align-items-center me-3">
                                <a class="nav-link" href="#" onclick="toggleTheme(); return false;" title="Cambiar tema" style="cursor:pointer;">
                                    <i class="material-icons" id="themeIcon" style="font-size: 24px; vertical-align: middle;">dark_mode</i>
                                    <span id="themeText" class="d-none d-md-inline" style="font-size:0.85rem;vertical-align:middle;">Modo Oscuro</span>
                                </a>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle" href="#" id="navbarDropdownMenuLink" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <img src="{{ asset('img/Minero.png') }}" alt="Perfil" class="icon-img"> 
                                    <span class="d-none d-lg-inline">{{ Auth::user()->nombre_completo }}</span>
                                </a>
                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdownMenuLink">
                                    <div class="dropdown-header">
                                        {{ Auth::user()->nombre_completo }}<br>
                                        <small class="text-muted">{{ Auth::user()->getRoleNames()->first() ?? 'Usuario' }}</small>
                                    </div>
                                    <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                        <img src="{{ asset('img/Minero.png') }}" alt="Perfil" class="icon-img"> Mi Perfil
                                    </a>
                                    <a class="dropdown-item" href="{{ route('profile.change-password') }}">
                                        <img src="{{ asset('img/Minero.png') }}" alt="Contraseña" class="icon-img"> Cambiar Contraseña
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <form id="logout-form" method="POST" action="{{ route('logout') }}" class="d-none">
                                        @csrf
                                    </form>
                                    <a class="dropdown-item text-danger" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                        <img src="{{ asset('img/Logo.png') }}" alt="Cerrar" class="icon-img"> Cerrar Sesión
                                    </a>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
            </nav>
            <!-- FIN NAVBAR -->

            <div class="content">
                <div class="container-fluid">
                    <!-- Componente de notificaciones -->
                    <x-notification />
                    
                    <!-- Componente de confirmación -->
                    <x-confirm-modal />

                    @yield('content')
                </div>
            </div>

        </div>
    </div>

    <!-- Scripts Material Dashboard -->
    <script src="{{ asset('assets/js/core/jquery.min.js') }}"></script>
    <script src="{{ asset('assets/js/core/popper.min.js') }}"></script>
    <script src="{{ asset('assets/js/core/bootstrap-material-design.min.js') }}"></script>
    <script src="{{ asset('assets/js/plugins/perfect-scrollbar.jquery.min.js') }}"></script>
    <script src="{{ asset('assets/js/material-dashboard.js?v=2.1.0') }}"></script>
    <script src="{{ asset('js/theme-fix.js?v=3.0') }}"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    <script src="{{ asset('js/icons-local.js') }}"></script>
    <script src="{{ asset('js/sidebar.js?v=1.2') }}"></script>

    @stack('scripts')

    <!-- Modal de Emergencia Global -->
    @auth
        @include('partials.emergency-alert-modal')
    @endauth

    <!-- Script global de utilidades y validaciones en tiempo real -->
    <script>
        // Función global para mostrar notificaciones centradas de alta visibilidad
        window.showNotification = function(type, message, duration = 5500) {
            const container = document.getElementById('notification-container');
            if (!container) {
                console.warn('Contenedor de notificaciones no encontrado');
                return;
            }

            // Evitar duplicar el mismo mensaje si ya está visible
            const existingTexts = container.querySelectorAll('.notification-alert__text');
            for (let i = 0; i < existingTexts.length; i++) {
                if (existingTexts[i].textContent.trim() === String(message).trim()) {
                    const parentAlert = existingTexts[i].closest('.notification-alert');
                    if (parentAlert) {
                        parentAlert.style.animation = 'none';
                        void parentAlert.offsetWidth;
                        parentAlert.style.animation = 'notifyCenterIn 0.25s ease forwards';
                    }
                    return;
                }
            }

            const alertClass = type === 'success' ? 'alert-success' :
                              type === 'error' ? 'alert-danger' :
                              type === 'warning' ? 'alert-warning' : 'alert-info';

            const iconClass = type === 'success' ? 'fa-check-circle' :
                             type === 'error' ? 'fa-exclamation-triangle' :
                             type === 'warning' ? 'fa-exclamation-circle' : 'fa-info-circle';

            const title = type === 'success' ? 'Operación exitosa' :
                         type === 'error' ? 'Atención — Revisa este dato' :
                         type === 'warning' ? 'Advertencia' : 'Información';

            const alertId = 'alert-' + Date.now() + '-' + Math.floor(Math.random() * 1000);

            const alertHtml = `
                <div id="${alertId}" class="alert ${alertClass} alert-dismissible fade show notification-alert" role="alert">
                    <div class="notification-alert__icon">
                        <i class="fas ${iconClass}"></i>
                    </div>
                    <div class="notification-alert__body">
                        <strong class="notification-alert__title">${title}</strong>
                        <div class="notification-alert__text">${message}</div>
                    </div>
                    <button type="button" class="notification-alert__close" data-dismiss="alert" aria-label="Cerrar notificación" onclick="this.closest('.notification-alert').remove()">&times;</button>
                </div>
            `;

            container.insertAdjacentHTML('beforeend', alertHtml);

            const newAlert = document.getElementById(alertId);

            // Auto-hide suave
            setTimeout(function() {
                if (newAlert && newAlert.parentNode) {
                    newAlert.style.animation = 'notifyCenterOut 0.35s ease-in forwards';
                    setTimeout(function() {
                        if (newAlert && newAlert.parentNode) {
                            newAlert.remove();
                        }
                    }, 340);
                }
            }, duration);
        };

        window.showSuccess = function(message, duration) {
            showNotification('success', message, duration);
        };

        window.showError = function(message, duration) {
            showNotification('error', message, duration);
        };

        window.showWarning = function(message, duration) {
            showNotification('warning', message, duration);
        };

        window.showInfo = function(message, duration) {
            showNotification('info', message, duration);
        };

        // Validaciones interactivas de formularios
        document.addEventListener('DOMContentLoaded', function() {
            document.body.classList.add('loaded');
            
            if (typeof $ !== 'undefined' && $.fn.tooltip) {
                $('[data-toggle="tooltip"]').tooltip();
            }

            const lettersPattern = /^[A-Za-zÁÉÍÓÚáéíóúÑñÜü\s]+$/;
            const phonePattern = /^[0-9+\s-]{6,20}$/;
            // CI boliviano: de 5 a 10 dígitos numéricos, con complemento opcional (ej. 8360821 o 8360821-1A)
            const ciPattern = /^[0-9]{5,10}(-[0-9A-Za-z]{1,3})?$/;
            const ciTypingPattern = /^[0-9]+(-[0-9A-Za-z]{0,3})?$/;

            function setFieldFeedback(input, messageText) {
                let fb = input.parentElement ? input.parentElement.querySelector('.client-invalid-feedback') : null;
                if (!fb && input.parentElement) {
                    fb = document.createElement('small');
                    fb.className = 'text-danger d-block mt-1 client-invalid-feedback font-weight-bold';
                    input.parentElement.appendChild(fb);
                }
                if (fb) {
                    fb.textContent = messageText;
                }
            }

            function markInvalid(input, messageKey, messageText, forceToast = false) {
                input.classList.add('is-invalid');
                setFieldFeedback(input, messageText);
                const flag = 'validationShown_' + messageKey;
                if ((forceToast || !input.dataset[flag]) && typeof window.showError === 'function') {
                    window.showError(messageText, 5500);
                    input.dataset[flag] = '1';
                }
            }

            function clearInvalid(input, messageKey) {
                input.classList.remove('is-invalid');
                if (messageKey) {
                    delete input.dataset['validationShown_' + messageKey];
                }
                if (input.parentElement) {
                    const fb = input.parentElement.querySelector('.client-invalid-feedback');
                    if (fb) fb.remove();
                }
            }

            // 1. Solo letras y espacios (nombres y apellidos)
            document.querySelectorAll('input[data-letters-only]').forEach(function(input) {
                input.addEventListener('input', function (e) {
                    const value = e.target.value;
                    if (value && !lettersPattern.test(value)) {
                        markInvalid(e.target, 'letters', 'Este campo solo permite letras y espacios.');
                    } else {
                        clearInvalid(e.target, 'letters');
                    }
                });
            });

            // 2. Carnet de Identidad (CI): empieza con números (5-10 dígitos, complemento opcional -1A)
            document.querySelectorAll('input[name="ci"], input[data-ci]').forEach(function(input) {
                input.addEventListener('input', function (e) {
                    const raw = e.target.value;
                    const value = raw.trim();
                    if (!value) {
                        clearInvalid(e.target, 'ci');
                        return;
                    }
                    // Si intenta escribir letras directamente sin número inicial o caracteres inválidos
                    if (!ciTypingPattern.test(value)) {
                        // Limpiar caracteres no válidos manteniendo dígitos y complemento válido
                        const cleaned = value.replace(/[^0-9A-Za-z-]/g, '').replace(/^[A-Za-z-]+/, '');
                        if (cleaned !== value) {
                            e.target.value = cleaned;
                        }
                        markInvalid(e.target, 'ci', 'El Carnet de Identidad (CI) solo permite números (5 a 10 dígitos, o complemento con guion ej: 8360821-1A).', true);
                    } else {
                        clearInvalid(e.target, 'ci');
                    }
                });

                input.addEventListener('blur', function (e) {
                    const value = e.target.value.trim();
                    if (value && !ciPattern.test(value)) {
                        markInvalid(e.target, 'ci_len', 'El CI debe tener entre 5 y 10 dígitos numéricos (ej: 8360821).', true);
                    } else {
                        clearInvalid(e.target, 'ci_len');
                    }
                });
            });

            // 3. Celular (6 a 20 caracteres numéricos, +, -)
            document.querySelectorAll('input[data-phone], input[name="celular"]').forEach(function(input) {
                input.addEventListener('input', function (e) {
                    const value = e.target.value;
                    if (value && !/^[0-9+\s-]+$/.test(value)) {
                        e.target.value = value.replace(/[^0-9+\s-]/g, '');
                        markInvalid(e.target, 'phone', 'El celular solo puede contener números, espacios, + y -.', true);
                    } else {
                        clearInvalid(e.target, 'phone');
                    }
                });

                input.addEventListener('blur', function (e) {
                    const value = e.target.value.trim();
                    if (value && !phonePattern.test(value)) {
                        markInvalid(e.target, 'phone_len', 'El celular debe tener entre 6 y 15 dígitos numéricos.', true);
                    } else {
                        clearInvalid(e.target, 'phone_len');
                    }
                });
            });

            // 4. PIN / N° Ficha (solo números/alfanumérico corto sin espacios especiales)
            document.querySelectorAll('input[name="pin"]').forEach(function(input) {
                input.addEventListener('input', function (e) {
                    const value = e.target.value;
                    if (value && !/^[0-9A-Za-z-]+$/.test(value)) {
                        e.target.value = value.replace(/[^0-9A-Za-z-]/g, '');
                        markInvalid(e.target, 'pin', 'El PIN / N° de ficha solo permite números y letras sin espacios.', true);
                    } else {
                        clearInvalid(e.target, 'pin');
                    }
                });
            });

            // 5. Fecha de nacimiento: validar mayoría de edad (>= 18 años) y no futura solo cuando la fecha esté completa
            function checkBirthDateInput(input, forceToast, isFinalCheck = false) {
                const value = (input.value || '').trim();
                if (!value) {
                    clearInvalid(input, 'age');
                    return true;
                }
                const parts = value.split('-');
                if (parts.length !== 3) {
                    clearInvalid(input, 'age');
                    return true;
                }

                const year = parseInt(parts[0], 10);
                const month = parseInt(parts[1], 10);
                const day = parseInt(parts[2], 10);

                // Mientras el usuario está escribiendo los dígitos del año (ej: 0001, 0019, 0199),
                // el año es menor a 1900. No mostrar notificación hasta que termine de escribir los 4 dígitos.
                if (isNaN(year) || year < 1900 || year > 2100) {
                    if (isFinalCheck) {
                        markInvalid(input, 'age', 'Ingresa una fecha de nacimiento completa con el año de 4 dígitos (ej: 1995).', forceToast);
                        return false;
                    }
                    clearInvalid(input, 'age');
                    return true;
                }

                const birthDate = new Date(year, month - 1, day);
                const today = new Date();
                today.setHours(0, 0, 0, 0);

                if (birthDate > today) {
                    markInvalid(input, 'age', 'La fecha de nacimiento no puede ser una fecha futura.', forceToast);
                    return false;
                }

                let age = today.getFullYear() - birthDate.getFullYear();
                const m = today.getMonth() - birthDate.getMonth();
                if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
                    age--;
                }

                if (age < 18) {
                    markInvalid(input, 'age', 'No se puede registrar trabajadores menores de 18 años (edad calculada: ' + age + ' años). La edad mínima es 18 años.', forceToast);
                    return false;
                }

                if (age > 85) {
                    markInvalid(input, 'age', 'Verifica la fecha de nacimiento ingresada (edad calculada: ' + age + ' años).', forceToast);
                    return false;
                }

                clearInvalid(input, 'age');
                return true;
            }

            document.querySelectorAll('input[name="fecha_nacimiento"]').forEach(function(input) {
                function scheduleBirthDateValidation() {
                    if (input._birthDebounceTimer) {
                        clearTimeout(input._birthDebounceTimer);
                    }
                    const val = (input.value || '').trim();
                    if (!val) {
                        clearInvalid(input, 'age');
                        return;
                    }
                    const parts = val.split('-');
                    const year = parts.length === 3 ? parseInt(parts[0], 10) : 0;
                    // Si el año aún no tiene los 4 dígitos completos (>= 1900), limpiar estado previo y esperar
                    if (!year || year < 1900 || year > 2100) {
                        clearInvalid(input, 'age');
                        return;
                    }
                    input._birthDebounceTimer = setTimeout(function() {
                        checkBirthDateInput(input, false, false);
                    }, 650);
                }

                input.addEventListener('keydown', function() {
                    if (input._birthDebounceTimer) {
                        clearTimeout(input._birthDebounceTimer);
                    }
                });

                input.addEventListener('input', scheduleBirthDateValidation);
                input.addEventListener('change', scheduleBirthDateValidation);

                input.addEventListener('blur', function(e) {
                    if (input._birthDebounceTimer) {
                        clearTimeout(input._birthDebounceTimer);
                    }
                    checkBirthDateInput(e.target, false, true);
                });
            });

            // 6. Validación al enviar formularios para evitar recargas con datos inválidos
            document.querySelectorAll('form').forEach(function(form) {
                form.addEventListener('submit', function(e) {
                    let hasError = false;
                    let firstInvalid = null;

                    const birthInput = form.querySelector('input[name="fecha_nacimiento"]');
                    if (birthInput) {
                        if (birthInput._birthDebounceTimer) {
                            clearTimeout(birthInput._birthDebounceTimer);
                        }
                        if (!checkBirthDateInput(birthInput, true, true)) {
                            hasError = true;
                            firstInvalid = firstInvalid || birthInput;
                        }
                    }

                    const ciInput = form.querySelector('input[name="ci"], input[data-ci]');
                    if (ciInput && ciInput.value.trim() && !ciPattern.test(ciInput.value.trim())) {
                        markInvalid(ciInput, 'ci_submit', 'El Carnet de Identidad (CI) debe tener entre 5 y 10 dígitos numéricos (ej: 8360821).', true);
                        hasError = true;
                        firstInvalid = firstInvalid || ciInput;
                    }

                    form.querySelectorAll('input[data-letters-only]').forEach(function(letterInput) {
                        if (letterInput.value.trim() && !lettersPattern.test(letterInput.value.trim())) {
                            markInvalid(letterInput, 'letters_submit', 'Los nombres y apellidos solo permiten letras y espacios.', true);
                            hasError = true;
                            firstInvalid = firstInvalid || letterInput;
                        }
                    });

                    if (hasError) {
                        e.preventDefault();
                        if (firstInvalid) {
                            firstInvalid.focus();
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>
