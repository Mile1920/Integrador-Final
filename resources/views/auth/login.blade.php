<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ingresar | Mina Porco</title>

    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/landing-vino-azul.css') }}">
    <script>
        // Aplica el tema guardado antes de pintar para evitar parpadeos.
        (function () {
            try {
                var t = localStorage.getItem('mina-porco-theme');
                if (t === 'light' || t === 'dark') { document.documentElement.setAttribute('data-theme', t); }
            } catch (e) {}
        })();
    </script>
</head>
<body class="lp lp-login">

<div class="lg-shell">
    <aside class="lg-panel">
        <div class="lg-marca">
            <img src="{{ asset('img/Logo.png') }}" alt="Mina Porco" width="84" height="84">
            <div class="login-header-text">
                <h1>Centro Minero Porco</h1>
                <p>Sistema de Gestión Integral</p>
            </div>
        </div>
        <p class="lg-frase">La seguridad de cada trabajador empieza con información clara y a tiempo.</p>
    </aside>

    <main class="lg-form-col">
        <div class="lg-card login-container">
            <x-auth-session-status class="error" :status="session('status')" />

            <form method="POST" action="{{ route('login') }}" id="loginForm">
                @csrf

                <div class="input-group">
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="Correo electrónico" aria-label="Correo electrónico" autocomplete="username">
                </div>
                @error('email') <div class="error" role="alert">{{ $message }}</div> @enderror

                <div class="input-group">
                    <input type="password" name="password" id="password" required placeholder="Contraseña" aria-label="Contraseña" autocomplete="current-password">
                    <button type="button" class="toggle-password" id="togglePassword" aria-label="Mostrar u ocultar contraseña">
                        <svg id="eyeIcon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
                @error('password') <div class="error" role="alert">{{ $message }}</div> @enderror

                <button type="submit" class="btn-login" id="btnLogin">
                    Ingresar al Sistema
                </button>
            </form>

            <div class="lg-pie footer-text">
                <p>¿No tienes cuenta? Contacta al administrador principal</p>
                <p><a href="{{ url('/') }}">← Volver al inicio</a></p>
                <p>© {{ date('Y') }} Mina Porco</p>
            </div>
        </div>
    </main>
</div>

<script src="{{ asset('js/theme-toggle.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#password');
        const eyeIcon = document.querySelector('#eyeIcon');

        if (togglePassword && password && eyeIcon) {
            password.setAttribute('type', 'password');

            togglePassword.addEventListener('click', function () {
                const isPassword = password.getAttribute('type') === 'password';
                password.setAttribute('type', isPassword ? 'text' : 'password');
                eyeIcon.innerHTML = isPassword
                    ? '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>'
                    : '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
            });
        }

        // Estado de carga del botón: solo evita doble envío, no altera la autenticación.
        const form = document.querySelector('#loginForm');
        const btn = document.querySelector('#btnLogin');
        if (form && btn) {
            form.addEventListener('submit', function () {
                if (form.checkValidity()) {
                    btn.disabled = true;
                    btn.textContent = 'Ingresando...';
                }
            });
        }
    });
</script>

</body>
</html>
