<!DOCTYPE html>
<html lang="es" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EMPRESA MINERA PORCO - Gestión Minera</title>

    <link rel="stylesheet" href="{{ asset('css/fonts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/design-tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/landing-vino-azul.css?v=3.1') }}">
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
<body class="lp">
    <a href="#contenido" class="lp-salto">Saltar al contenido principal</a>

    <!-- Navigation -->
    <header class="lp-header">
        <nav class="lp-nav" aria-label="Principal">
            <a href="#inicio" class="lp-brand">
                <img src="{{ asset('img/Logo.png') }}" alt="Logo Mina Porco" width="44" height="44">
                <h1>Centro Minero Porco</h1>
            </a>
            <div class="lp-acciones">
                <div class="lp-links" id="lpMenu">
                    <a href="#inicio">Inicio</a>
                    <a href="#caracteristicas">Características</a>
                    <a href="#inteligencia-artificial">IA y Machine Learning</a>
                    <a href="#como-funciona">Cómo Funciona</a>
                    <a href="#contacto">Contacto</a>
                    <a href="{{ route('login') }}" class="lp-btn">Iniciar Sesión</a>
                </div>
                <button type="button" class="lp-theme" onclick="toggleTheme()" aria-label="Cambiar entre tema claro y oscuro">
                    <span id="themeIcon" aria-hidden="true"></span>
                </button>
                <button type="button" class="lp-burger" id="lpBurger" aria-label="Abrir menú de navegación" aria-expanded="false" aria-controls="lpMenu">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
                </button>
            </div>
        </nav>
    </header>

    <main id="contenido">
        <!-- Hero Section -->
        <section id="inicio" class="lp-hero">
            <svg class="lp-topo" viewBox="0 0 1200 600" preserveAspectRatio="xMidYMid slice" fill="none" stroke="currentColor" stroke-width="1.2" aria-hidden="true">
                <path d="M-20 420 C 180 330, 340 480, 540 390 S 900 300, 1220 400"/>
                <path d="M-20 380 C 190 290, 350 440, 550 350 S 900 260, 1220 360"/>
                <path d="M-20 340 C 200 250, 360 400, 560 310 S 900 220, 1220 320"/>
                <path d="M-20 300 C 210 210, 370 360, 570 270 S 900 180, 1220 280"/>
                <path d="M-20 260 C 220 170, 380 320, 580 230 S 900 140, 1220 240"/>
                <path d="M-20 520 C 160 450, 360 560, 560 480 S 920 420, 1220 500"/>
                <path d="M-20 480 C 170 410, 370 520, 570 440 S 920 380, 1220 460"/>
            </svg>
            <div class="lp-hero-content">
                <h2>EMPRESA MINERA PORCO</h2>
                <p>Optimiza operaciones, mejora la seguridad y maximiza la eficiencia en tu mina con tecnología de última generación adaptada a las necesidades de la industria minera boliviana</p>
            </div>
            <svg class="lp-divisor lp-divisor-hero" viewBox="0 0 1440 70" preserveAspectRatio="none" aria-hidden="true">
                <path d="M0 40 C 240 90, 480 0, 720 30 S 1200 80, 1440 20 L1440 70 L0 70 Z"/>
            </svg>
        </section>

        <!-- Stats Section -->
        <section class="lp-stats" aria-label="Resumen del sistema">
            <div class="lp-grid">
                <div class="lp-card lp-stat">
                    <span class="lp-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
                    <strong>Personal</strong>
                    <span class="lp-sub">Perfiles y asistencia</span>
                </div>
                <div class="lp-card lp-stat">
                    <span class="lp-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></span>
                    <strong>Seguridad</strong>
                    <span class="lp-sub">Incidentes y alertas</span>
                </div>
                <div class="lp-card lp-stat">
                    <span class="lp-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg></span>
                    <strong>Sensores</strong>
                    <span class="lp-sub">Lecturas recibidas</span>
                </div>
                <div class="lp-card lp-stat">
                    <span class="lp-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/></svg></span>
                    <strong>IA y Análisis</strong>
                    <span class="lp-sub">Isolation Forest y reglas</span>
                </div>
            </div>
        </section>

        <!-- Features Section -->
        <section class="lp-section lp-section-azul" id="caracteristicas">
            <div class="lp-wrap">
                <h2 class="lp-title">Características Principales</h2>
                <div class="lp-grid">
                    <div class="lp-card">
                        <span class="lp-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
                        <h3>Gestión de Personal</h3>
                        <p>Control completo de asistencia, horarios, turnos, capacitaciones y evaluación de desempeño de todos los trabajadores mineros.</p>
                    </div>
                    <div class="lp-card">
                        <span class="lp-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8l-9-5-9 5v8l9 5 9-5V8z"/><path d="M3 8l9 5 9-5M12 13v8"/></svg></span>
                        <h3>Solicitudes de herramientas</h3>
                        <p>Registro y seguimiento de solicitudes de equipo realizadas por los trabajadores.</p>
                    </div>
                    <div class="lp-card">
                        <span class="lp-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg></span>
                        <h3>Monitoreo de seguridad</h3>
                        <p>Lecturas de sensores, alertas registradas e incidentes para apoyar la respuesta del equipo.</p>
                    </div>
                    <div class="lp-card">
                        <span class="lp-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/></svg></span>
                        <h3>Reportes y estadísticas</h3>
                        <p>Consulta los registros disponibles de trabajadores, ingresos, incidentes y sensores.</p>
                    </div>
                    <div class="lp-card">
                        <span class="lp-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></svg></span>
                        <h3>Alertas de seguridad</h3>
                        <p>Consulta eventos y lecturas que activan las reglas de seguridad configuradas.</p>
                    </div>
                    <div class="lp-card">
                        <span class="lp-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="14" height="10" rx="2"/><rect x="14" y="9" width="8" height="12" rx="2"/><path d="M6 18h6"/></svg></span>
                        <h3>Diseño adaptable</h3>
                        <p>Acceso desde computadora, tableta y teléfono mediante una interfaz que se adapta al tamaño de pantalla.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- AI & Machine Learning Section -->
        <section class="lp-section lp-section-vino" id="inteligencia-artificial">
            <div class="lp-wrap">
                <h2 class="lp-title">INTELIGENCIA ARTIFICIAL APLICADA A LA SEGURIDAD MINERA</h2>
                <p class="lp-lead">
                    El sistema integra técnicas de Machine Learning para analizar patrones de comportamiento en los datos de monitoreo, identificar observaciones anómalas y proporcionar información de apoyo para la evaluación de condiciones ambientales y estructurales en el entorno minero.
                </p>

                <!-- Diagrama conceptual SVG de flujo arquitectónico (sin cifras ficticias) -->
                <div class="lp-ai-flow">
                    <svg viewBox="0 0 920 110" class="w-100" role="img" aria-label="Flujo conceptual: Sensores y Datasets hacia Preprocesamiento, Isolation Forest, Sistema Experto y Panel de Monitoreo">
                        <defs>
                            <linearGradient id="mlFlowGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                <stop offset="0%" stop-color="#651C38"/>
                                <stop offset="100%" stop-color="#1E3A8A"/>
                            </linearGradient>
                        </defs>
                        <rect x="8" y="20" width="160" height="62" rx="10" fill="url(#mlFlowGrad)" stroke="#22D3EE" stroke-width="1.2"/>
                        <text x="88" y="48" text-anchor="middle" fill="#FFFFFF" font-size="12" font-weight="700">Sensores / Datasets</text>
                        <text x="88" y="66" text-anchor="middle" fill="#CBD5E1" font-size="10">Variables reales</text>

                        <path d="M172 51 L198 51" stroke="#22D3EE" stroke-width="2" marker-end="none"/>
                        <polygon points="196,46 205,51 196,56" fill="#22D3EE"/>

                        <rect x="206" y="20" width="160" height="62" rx="10" fill="url(#mlFlowGrad)" stroke="#22D3EE" stroke-width="1.2"/>
                        <text x="286" y="48" text-anchor="middle" fill="#FFFFFF" font-size="12" font-weight="700">Preprocesamiento</text>
                        <text x="286" y="66" text-anchor="middle" fill="#CBD5E1" font-size="10">Limpieza y escalado</text>

                        <path d="M370 51 L396 51" stroke="#22D3EE" stroke-width="2"/>
                        <polygon points="394,46 403,51 394,56" fill="#22D3EE"/>

                        <rect x="404" y="20" width="160" height="62" rx="10" fill="url(#mlFlowGrad)" stroke="#22D3EE" stroke-width="1.2"/>
                        <text x="484" y="48" text-anchor="middle" fill="#FFFFFF" font-size="12" font-weight="700">Isolation Forest</text>
                        <text x="484" y="66" text-anchor="middle" fill="#CBD5E1" font-size="10">Normal (1) / Anómala (-1)</text>

                        <path d="M568 51 L594 51" stroke="#22D3EE" stroke-width="2"/>
                        <polygon points="592,46 601,51 592,56" fill="#22D3EE"/>

                        <rect x="602" y="20" width="150" height="62" rx="10" fill="url(#mlFlowGrad)" stroke="#22D3EE" stroke-width="1.2"/>
                        <text x="677" y="48" text-anchor="middle" fill="#FFFFFF" font-size="12" font-weight="700">Sistema Experto</text>
                        <text x="677" y="66" text-anchor="middle" fill="#CBD5E1" font-size="10">Reglas IF-THEN</text>

                        <path d="M756 51 L782 51" stroke="#22D3EE" stroke-width="2"/>
                        <polygon points="780,46 789,51 780,56" fill="#22D3EE"/>

                        <rect x="790" y="20" width="122" height="62" rx="10" fill="url(#mlFlowGrad)" stroke="#22D3EE" stroke-width="1.2"/>
                        <text x="851" y="48" text-anchor="middle" fill="#FFFFFF" font-size="12" font-weight="700">Panel Web</text>
                        <text x="851" y="66" text-anchor="middle" fill="#CBD5E1" font-size="10">Historial y alertas</text>
                    </svg>
                    <p class="lp-ai-flow-caption">Arquitectura desacoplada Python (FastAPI + Scikit-learn) integrada con Laravel y PostgreSQL</p>
                </div>

                <div class="lp-grid">
                    <div class="lp-card">
                        <span class="lp-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg></span>
                        <span class="lp-ai-badge">A. Machine Learning</span>
                        <h3>Detección de Patrones Atípicos</h3>
                        <p>Análisis de datos para identificar comportamientos atípicos mediante aprendizaje no supervisado sobre registros validados.</p>
                    </div>

                    <div class="lp-card">
                        <span class="lp-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg></span>
                        <span class="lp-ai-badge">B. Isolation Forest</span>
                        <h3>Algoritmo No Supervisado</h3>
                        <p>Algoritmo de aprendizaje no supervisado utilizado para detectar observaciones anómalas (<code>-1</code>) frente a observaciones normales (<code>1</code>).</p>
                    </div>

                    <div class="lp-card">
                        <span class="lp-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8"/><path d="M17 7h4v4"/></svg></span>
                        <span class="lp-ai-badge">C. Movimientos de Tierra</span>
                        <h3>Análisis Geoespacial y de Magnitud</h3>
                        <p>Análisis de variables relacionadas con movimientos de tierra y comportamientos del terreno, utilizando las características disponibles en el dataset de referencia.</p>
                    </div>

                    <div class="lp-card">
                        <span class="lp-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg></span>
                        <span class="lp-ai-badge">D. Monitoreo Inteligente</span>
                        <h3>Condiciones Ambientales y Estructurales</h3>
                        <p>Análisis independiente de mediciones ambientales y estructurales obtenidas mediante los sensores disponibles en la infraestructura minera.</p>
                    </div>

                    <div class="lp-card">
                        <span class="lp-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg></span>
                        <span class="lp-ai-badge">E. Sistema Experto</span>
                        <h3>Reglas Técnicas Validadas</h3>
                        <p>Evaluación complementaria mediante reglas técnicas IF-THEN y criterios de seguridad validados que prevalecen sobre el puntaje estadístico.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Process Section -->
        <section class="lp-section lp-section-grad" id="como-funciona">
            <div class="lp-wrap">
                <h2 class="lp-title">Cómo Funciona</h2>
                <div class="lp-steps">
                    <div class="lp-card lp-step">
                        <div class="lp-num" aria-hidden="true">1</div>
                        <h4>Acceso al sistema</h4>
                        <p>Inicia sesión con la cuenta que te asignó la administración del sistema.</p>
                    </div>
                    <div class="lp-card lp-step">
                        <div class="lp-num" aria-hidden="true">2</div>
                        <h4>Áreas y trabajadores</h4>
                        <p>Consulta los perfiles y registros de asistencia según los permisos de tu cuenta.</p>
                    </div>
                    <div class="lp-card lp-step">
                        <div class="lp-num" aria-hidden="true">3</div>
                        <h4>Registro de sensores</h4>
                        <p>Configura dispositivos y revisa las lecturas recibidas por el sistema.</p>
                    </div>
                    <div class="lp-card lp-step">
                        <div class="lp-num" aria-hidden="true">4</div>
                        <h4>Alertas e informes</h4>
                        <p>Consulta alertas, incidentes, análisis de IA e informes basados en los registros disponibles.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="lp-footer" id="contacto">
        <div class="lp-footer-grid">
            <div>
                <h3>EMPRESA MINERA PORCO</h3>
                <p>Plataforma de gestión minera diseñada para optimizar operaciones y mejorar la seguridad en la industria minera boliviana.</p>
            </div>
            <div>
                <h3>Contacto</h3>
                <ul>
                    <li>Administración del sistema</li>
                    <li>Centro Minero Porco Illapa</li>
                </ul>
            </div>
            <div>
                <h3>Enlaces Rápidos</h3>
                <ul>
                    <li><a href="#inicio">Inicio</a></li>
                    <li><a href="#caracteristicas">Características</a></li>
                    <li><a href="#inteligencia-artificial">IA y Machine Learning</a></li>
                    <li><a href="#como-funciona">Cómo Funciona</a></li>
                    <li><a href="{{ route('login') }}">Ingresar al Sistema</a></li>
                </ul>
            </div>
        </div>
        <div class="lp-footer-bottom">
            <p>&copy; {{ date('Y') }} EMPRESA MINERA PORCO. Todos los derechos reservados.</p>
        </div>
    </footer>

    <script src="{{ asset('js/theme-toggle.js') }}"></script>
    <script>
        // Menú hamburguesa (por debajo de 1100 px)
        (function () {
            var burger = document.getElementById('lpBurger');
            var menu = document.getElementById('lpMenu');
            if (burger && menu) {
                burger.addEventListener('click', function () {
                    var abierto = menu.classList.toggle('abierto');
                    burger.setAttribute('aria-expanded', abierto ? 'true' : 'false');
                });
            }
        })();

        // Smooth Scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                const destino = this.getAttribute('href');
                if (destino.length < 2) { return; }
                const target = document.querySelector(destino);
                if (target) {
                    e.preventDefault();
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    const menu = document.getElementById('lpMenu');
                    if (menu) { menu.classList.remove('abierto'); }
                }
            });
        });
    </script>
</body>
</html>
