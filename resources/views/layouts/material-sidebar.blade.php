<div class="sidebar" id="sidebarMenu" data-color="purple" data-background-color="black">
    <div class="logo d-flex align-items-center justify-content-between px-3">
        <a href="{{ route('dashboard') }}" class="simple-text logo-normal" title="Mina Porco">
            <span class="logo-full">MINA PORCO</span>
            <span class="logo-mini" aria-hidden="true">MP</span>
        </a>
        <button type="button" id="sidebarCloseMobile" class="sidebar-close-mobile d-lg-none" aria-label="Cerrar menú lateral" title="Cerrar menú">
            &times;
        </button>
    </div>
    <div class="sidebar-wrapper">
        <ul class="nav">
            <li class="nav-item {{ request()->is('dashboard') ? 'active' : '' }}">
                <a class="nav-link sidebar-link" href="{{ route('dashboard') }}" title="Dashboard" data-tooltip="Dashboard">
                    <span class="sidebar-icon">@include('partials.ui.icon-dashboard')</span>
                    <span class="sidebar-text">Dashboard</span>
                </a>
            </li>

            <!-- Centro de Alertas -->
            <li class="nav-item {{ request()->routeIs('alerts.index') ? 'active' : '' }}">
                <a class="nav-link sidebar-link" href="{{ route('alerts.index') }}" title="Alertas" data-tooltip="Alertas">
                    <span class="sidebar-icon">@include('partials.ui.icon-bell')</span>
                    <span class="sidebar-text">Alertas</span>
                </a>
            </li>

            <!-- Áreas -->
            @if(auth()->user()->hasAnyRole(['administrador-principal', 'administrador-area']))
                <li class="nav-item {{ request()->routeIs('areas.*') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ route('areas.index') }}" title="Áreas" data-tooltip="Áreas">
                        <span class="sidebar-icon">@include('partials.ui.icon-areas')</span>
                        <span class="sidebar-text">Áreas</span>
                    </a>
                </li>
            @endif

            <!-- Cargos -->
            @if(auth()->user()->hasAnyRole(['administrador-principal', 'administrador-area']))
                <li class="nav-item {{ request()->routeIs('cargos.*') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ route('cargos.index') }}" title="Cargos" data-tooltip="Cargos">
                        <span class="sidebar-icon">@include('partials.ui.icon-cargos')</span>
                        <span class="sidebar-text">Cargos</span>
                    </a>
                </li>
            @endif

            <!-- Trabajadores -->
            @if(auth()->user()->hasAnyRole(['administrador-principal', 'administrador-area']))
                <li class="nav-item {{ request()->routeIs('trabajadores.*') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ route('trabajadores.index') }}" title="Trabajadores" data-tooltip="Trabajadores">
                        <span class="sidebar-icon">@include('partials.ui.icon-workers')</span>
                        <span class="sidebar-text">Trabajadores</span>
                    </a>
                </li>
            @endif

            <!-- Control Grupal -->
            @if(auth()->user()->hasAnyRole(['administrador-principal', 'administrador-area']))
                <li class="nav-item {{ request()->routeIs('control-grupal.*') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ route('control-grupal.index') }}" title="Control Grupal" data-tooltip="Control Grupal">
                        <span class="sidebar-icon">@include('partials.ui.icon-group')</span>
                        <span class="sidebar-text">Control Grupal</span>
                    </a>
                </li>
            @endif

            <!-- Sensores -->
            @if(auth()->user()->hasAnyRole(['administrador-principal', 'administrador-area', 'tecnico']))
                <li class="nav-item {{ request()->routeIs('sensor-dashboard', 'sensors.*') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ auth()->user()->hasRole('tecnico') ? route('sensors.index') : route('sensor-dashboard') }}" title="Sensores" data-tooltip="Sensores">
                        <span class="sidebar-icon">@include('partials.ui.icon-sensor')</span>
                        <span class="sidebar-text">Sensores</span>
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('ml.*') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ route('ml.index') }}" title="Análisis Inteligente (ML)" data-tooltip="Análisis IA / ML">
                        <span class="sidebar-icon">@include('partials.ui.icon-chart')</span>
                        <span class="sidebar-text">Análisis IA / ML</span>
                    </a>
                </li>
            @endif

            <!-- Mapa de la Mina (vista 2D) -->
            @if(auth()->user()->hasAnyRole(['administrador-principal', 'administrador-area', 'tecnico', 'trabajador']))
                <li class="nav-item {{ request()->routeIs('business.flow.mine2d') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ route('business.flow.mine2d') }}" title="Mapa Mina 2D" data-tooltip="Mapa Mina 2D">
                        <span class="sidebar-icon">@include('partials.ui.icon-map')</span>
                        <span class="sidebar-text">Mapa Mina 2D</span>
                    </a>
                </li>
            @endif

            <!-- Incidentes -->
            @if(auth()->user()->hasAnyRole(['administrador-principal', 'administrador-area', 'tecnico']))
                <li class="nav-item {{ request()->routeIs('incidentes.*') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ route('incidentes.index') }}" title="Incidentes" data-tooltip="Incidentes">
                        <span class="sidebar-icon">@include('partials.ui.icon-incident')</span>
                        <span class="sidebar-text">Incidentes</span>
                    </a>
                </li>
            @endif

            <!-- Estadísticas -->
            @if(auth()->user()->hasAnyRole(['administrador-principal', 'administrador-area']))
                <li class="nav-item {{ request()->routeIs('estadisticas.index') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ route('estadisticas.index') }}" title="Estadísticas" data-tooltip="Estadísticas">
                        <span class="sidebar-icon">@include('partials.ui.icon-chart')</span>
                        <span class="sidebar-text">Estadísticas</span>
                    </a>
                </li>
            @endif

            <!-- Reportes -->
            @if(auth()->user()->hasRole('administrador-principal'))
                <li class="nav-item {{ request()->routeIs('reportes.*') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ route('reportes.index') }}" title="Reportes" data-tooltip="Reportes">
                        <span class="sidebar-icon">@include('partials.ui.icon-report')</span>
                        <span class="sidebar-text">Reportes</span>
                    </a>
                </li>
            @endif

            <!-- Estado del Sistema -->
            @if(auth()->user()->hasRole('administrador-principal'))
                <li class="nav-item {{ request()->routeIs('system.status') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ route('system.status') }}" title="Estado Sistema" data-tooltip="Estado Sistema">
                        <span class="sidebar-icon">@include('partials.ui.icon-server')</span>
                        <span class="sidebar-text">Estado Sistema</span>
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('backups.*') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ route('backups.index') }}" title="Copias Seguridad" data-tooltip="Copias Seguridad">
                        <span class="sidebar-icon">@include('partials.ui.icon-database')</span>
                        <span class="sidebar-text">Copias Seguridad</span>
                    </a>
                </li>
            @endif

            <!-- Auditoría y Seguridad -->
            @if(auth()->user()->hasRole('administrador-principal'))
                <li class="nav-item {{ request()->routeIs('auditoria.*') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ route('auditoria.index') }}" title="Auditoría y Seguridad" data-tooltip="Auditoría y Seguridad">
                        <span class="sidebar-icon">@include('partials.ui.icon-shield')</span>
                        <span class="sidebar-text">Auditoría y Seg.</span>
                    </a>
                </li>
            @endif

            @if(auth()->user()->hasRole('trabajador'))
                <li class="nav-item {{ request()->routeIs('mi.ingreso.form') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ route('mi.ingreso.form') }}" title="Registrar Ingreso" data-tooltip="Registrar Ingreso">
                        <span class="sidebar-icon">@include('partials.ui.icon-login')</span>
                        <span class="sidebar-text">Registrar Ingreso</span>
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('mi.salida.form') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ route('mi.salida.form') }}" title="Registrar Salida" data-tooltip="Registrar Salida">
                        <span class="sidebar-icon">@include('partials.ui.icon-logout')</span>
                        <span class="sidebar-text">Registrar Salida</span>
                    </a>
                </li>
                <li class="nav-item {{ request()->routeIs('mi.reportar.form') ? 'active' : '' }}">
                    <a class="nav-link sidebar-link" href="{{ route('mi.reportar.form') }}" title="Reportar Incidente" data-tooltip="Reportar Incidente">
                        <span class="sidebar-icon">@include('partials.ui.icon-flag')</span>
                        <span class="sidebar-text">Reportar Incidente</span>
                    </a>
                </li>
            @endif


            <li class="nav-item mt-5">
                <a class="nav-link sidebar-link text-danger" href="#" title="Cerrar Sesión" data-tooltip="Cerrar Sesión" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <span class="sidebar-icon">@include('partials.ui.icon-logout')</span>
                    <span class="sidebar-text">Cerrar Sesión</span>
                </a>
            </li>
        </ul>
    </div>
</div>
