@extends('layouts.app')
@section('title', 'Mapa 2D — Mina Subterránea')
@php use Illuminate\Support\Str; @endphp

@section('content')
<div class="container-fluid px-3 px-md-4">
    <!-- Encabezado del Módulo -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h2 class="mb-0 font-weight-bold" style="letter-spacing: -0.02em;">
                <i class="fas fa-layer-group text-primary mr-1"></i> Mapa 2D — Mina Subterránea
            </h2>
            <p class="text-muted mb-0 small">
                Monitoreo interactivo de niveles, galerías y telemetría de sensores en tiempo real · Centro Minero Porco Illapa
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('sensors.index') }}" class="btn btn-outline-info btn-sm">
                <i class="fas fa-microchip"></i> Listado de Sensores
            </a>
            <a href="{{ route('business.flow') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-arrow-left"></i> Volver al Flujo
            </a>
        </div>
    </div>

    <!-- Barra de Filtros y Resumen Operativo -->
    <div class="card mb-3 filter-panel-card">
        <div class="card-body py-2 px-3">
            <div class="row align-items-center">
                <!-- Filtros Interactivos -->
                <div class="col-xl-9 col-lg-8 col-12 mb-2 mb-lg-0">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="small font-weight-bold text-muted mr-1">
                            <i class="fas fa-filter text-primary"></i> Filtrar mapa:
                        </span>

                        <!-- Tipo de sensor -->
                        <select id="filterTipo" class="custom-select custom-select-sm map-filter-select" aria-label="Filtrar por tipo de sensor">
                            <option value="all">Todos los Tipos</option>
                            @foreach($tiposDisponibles as $tipo)
                                <option value="{{ $tipo['key'] }}">{{ $tipo['nombre'] }}</option>
                            @endforeach
                        </select>

                        <!-- Nivel -->
                        <select id="filterNivel" class="custom-select custom-select-sm map-filter-select" aria-label="Filtrar por nivel de mina">
                            <option value="all">Todos los Niveles</option>
                            @foreach($nivelesDisponibles as $niv)
                                <option value="{{ $niv }}">Nivel {{ $niv }}</option>
                            @endforeach
                        </select>

                        <!-- Galería / Área -->
                        <select id="filterGaleria" class="custom-select custom-select-sm map-filter-select" aria-label="Filtrar por galería">
                            <option value="all">Todas las Galerías</option>
                            @foreach($galeriasDisponibles as $gal)
                                <option value="{{ $gal->id }}">{{ $gal->nombre }} ({{ $gal->nivel }})</option>
                            @endforeach
                        </select>

                        <!-- Estado operativo -->
                        <select id="filterOperativo" class="custom-select custom-select-sm map-filter-select" aria-label="Filtrar por estado operativo">
                            <option value="all">Estado: Todos</option>
                            <option value="activo">Activo</option>
                            <option value="inactivo">Inactivo</option>
                        </select>

                        <!-- Nivel de Riesgo -->
                        <select id="filterRiesgo" class="custom-select custom-select-sm map-filter-select" aria-label="Filtrar por nivel de riesgo">
                            <option value="all">Riesgo: Todos</option>
                            <option value="normal">🟢 Normal</option>
                            <option value="advertencia">🟡 Advertencia</option>
                            <option value="critico">🔴 Crítico</option>
                            <option value="desconectado">⚪ Desconectado</option>
                        </select>

                        <button type="button" id="btnResetFilters" class="btn btn-outline-secondary btn-sm py-1 px-2" title="Restablecer filtros">
                            <i class="fas fa-undo"></i> Limpiar
                        </button>
                    </div>
                </div>

                <!-- Resumen de Estados por Color Normativo -->
                <div class="col-xl-3 col-lg-4 col-12 text-lg-right">
                    <div class="d-inline-flex flex-wrap align-items-center gap-2 justify-content-lg-end">
                        <span class="badge badge-pill badge-dark px-2 py-1" title="Total de sensores instalados">
                            Total: <strong id="countTotal">{{ $resumenEstados['total'] }}</strong>
                        </span>
                        <span class="badge badge-pill status-badge-normal px-2 py-1" title="Sensores en funcionamiento normal">
                            🟢 <span id="countNormal">{{ $resumenEstados['normal'] }}</span>
                        </span>
                        <span class="badge badge-pill status-badge-warning px-2 py-1" title="Sensores en umbral de advertencia">
                            🟡 <span id="countAdvertencia">{{ $resumenEstados['advertencia'] }}</span>
                        </span>
                        <span class="badge badge-pill status-badge-danger px-2 py-1" title="Sensores en condición crítica">
                            🔴 <span id="countCritico">{{ $resumenEstados['critico'] }}</span>
                        </span>
                        <span class="badge badge-pill status-badge-offline px-2 py-1" title="Sensores desconectados o inactivos">
                            ⚪ <span id="countOffline">{{ $resumenEstados['desconectado'] }}</span>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contenedor Principal: Mapa 2D con Panel Lateral Flash Card -->
    <div class="row">
        <!-- Lienzo del Mapa 2D Subterráneo -->
        <div id="mapContainerCol" class="col-12 transition-all">
            <div class="card mb-3 shadow-lg border-0 map-card">
                <div class="card-body p-3 p-md-4">
                    <!-- Leyenda de simbología -->
                    <div class="mine-legend d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 pb-2 border-bottom border-dark">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge badge-primary"><i class="fas fa-sort-numeric-down mr-1"></i> Nivel</span>
                            <span class="badge badge-info"><i class="fas fa-dungeon mr-1"></i> Galería / Labor</span>
                            <span class="badge status-badge-normal"><i class="fas fa-check-circle mr-1"></i> Normal</span>
                            <span class="badge status-badge-warning"><i class="fas fa-exclamation-triangle mr-1"></i> Advertencia</span>
                            <span class="badge status-badge-danger"><i class="fas fa-radiation-alt mr-1"></i> Crítico</span>
                            <span class="badge status-badge-offline"><i class="fas fa-power-off mr-1"></i> Desconectado</span>
                        </div>
                        <div class="small text-muted font-italic">
                            <i class="fas fa-mouse-pointer mr-1"></i> Haz clic sobre cualquier sensor para abrir su tarjeta informativa
                        </div>
                    </div>

                    <!-- Estructura Esquemática 2D de la Mina -->
                    <div class="mine-map" id="mineMapCanvas">
                        @php
                            $sensorsByArea = $enrichedSensors->groupBy('area_id');
                        @endphp

                        @forelse($levels as $nivel => $areas)
                            <div class="mine-level" data-nivel="{{ $nivel ?: 'sin_nivel' }}">
                                <div class="level-label">
                                    <span class="level-pill">
                                        <i class="fas fa-arrows-alt-v mr-1"></i> Nivel {{ $nivel ?: 'Sin nivel' }}
                                    </span>
                                </div>
                                <div class="level-track">
                                    @foreach($areas as $area)
                                        @php
                                            $areaSensors = $sensorsByArea->get($area->id, collect());
                                        @endphp
                                        <div class="gallery" data-gallery-id="{{ $area->id }}" data-nivel="{{ $nivel }}">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <div class="gallery-name">
                                                    <i class="fas fa-road text-info mr-1"></i> {{ $area->nombre }}
                                                </div>
                                                <span class="gallery-badge small text-muted">
                                                    {{ $areaSensors->count() }} {{ Str::plural('sensor', $areaSensors->count()) }}
                                                </span>
                                            </div>

                                            <div class="sensor-row">
                                                @forelse($areaSensors as $sensor)
                                                    <button type="button" 
                                                            class="sensor-node sensor-dot {{ $sensor['riesgo_nivel'] }}" 
                                                            data-sensor-id="{{ $sensor['id'] }}"
                                                            data-device-id="{{ $sensor['device_id'] }}"
                                                            data-tipo="{{ $sensor['tipo_key'] }}"
                                                            data-nivel="{{ $sensor['nivel'] }}"
                                                            data-galeria-id="{{ $sensor['area_id'] }}"
                                                            data-riesgo="{{ $sensor['riesgo_nivel'] }}"
                                                            data-operativo="{{ $sensor['estado_operativo'] }}"
                                                            title="{{ $sensor['nombre'] }} ({{ $sensor['tipo_nombre'] }}): {{ $sensor['valor_actual_formateado'] }} {{ $sensor['unidad'] }} · {{ $sensor['riesgo_etiqueta'] }}"
                                                            aria-label="Sensor {{ $sensor['device_id'] }}">
                                                        <span class="sensor-icon mr-1">
                                                            <i class="{{ $sensor['tipo_icono'] }}"></i>
                                                        </span>
                                                        <span class="sensor-text">
                                                            {{ Str::limit($sensor['device_id'], 7, '') }}
                                                        </span>
                                                        <span class="sensor-pulse"></span>
                                                    </button>
                                                @empty
                                                    <span class="text-muted small font-italic py-1 px-2">Sin sensores instalados en esta galería</span>
                                                @endforelse
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @empty
                            <div class="alert alert-info mb-0">Aún no hay niveles definidos en el sistema.</div>
                        @endforelse

                        @php
                            $unassigned = $enrichedSensors->whereNull('area_id');
                        @endphp
                        @if($unassigned->count())
                            <div class="mine-level mt-3" data-nivel="sin_nivel">
                                <div class="level-label text-muted">
                                    <span class="level-pill bg-secondary text-white">
                                        <i class="fas fa-question-circle mr-1"></i> Sensores sin galería asignada
                                    </span>
                                </div>
                                <div class="level-track">
                                    <div class="gallery" data-gallery-id="none" data-nivel="sin_nivel">
                                        <div class="sensor-row">
                                            @foreach($unassigned as $sensor)
                                                <button type="button" 
                                                        class="sensor-node sensor-dot {{ $sensor['riesgo_nivel'] }}" 
                                                        data-sensor-id="{{ $sensor['id'] }}"
                                                        data-device-id="{{ $sensor['device_id'] }}"
                                                        data-tipo="{{ $sensor['tipo_key'] }}"
                                                        data-nivel="{{ $sensor['nivel'] }}"
                                                        data-galeria-id="none"
                                                        data-riesgo="{{ $sensor['riesgo_nivel'] }}"
                                                        data-operativo="{{ $sensor['estado_operativo'] }}"
                                                        title="{{ $sensor['nombre'] }} · {{ $sensor['riesgo_etiqueta'] }}"
                                                        aria-label="Sensor sin área {{ $sensor['device_id'] }}">
                                                    <span class="sensor-icon mr-1">
                                                        <i class="{{ $sensor['tipo_icono'] }}"></i>
                                                    </span>
                                                    <span class="sensor-text">
                                                        {{ Str::limit($sensor['device_id'], 7, '') }}
                                                    </span>
                                                    <span class="sensor-pulse"></span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Centrado Flash Card Informativa del Sensor (Overlay fijo sobre el mapa sin desplazarlo) -->
        <div id="sensorDetailPanel" class="fc-modal-overlay d-none" role="dialog" aria-modal="true" aria-labelledby="fcDeviceId">
            <div class="card border-0 flash-card" id="flashCardDialog">
                <!-- Encabezado con degradado magenta, violeta y azul -->
                <div class="card-header flash-card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                    <div class="d-flex align-items-center" style="gap: 12px;">
                        <span id="fcIconWrap" class="fc-type-avatar">
                            <i id="fcTipoIcon" class="fas fa-microchip"></i>
                        </span>
                        <div>
                            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
                                <h5 id="fcDeviceId" class="mb-0 font-weight-bold text-white">Sensor</h5>
                                <span id="fcHeaderOperativoBadge" class="badge badge-success">Activo</span>
                            </div>
                            <div id="fcHeaderNombre" class="small text-white-50 font-weight-600">Nombre del sensor</div>
                            <small id="fcTipoNombre" class="text-info font-weight-600">Tipo de sensor · Categoría</small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center" style="gap: 10px;">
                        <span id="fcRiesgoBadge" class="badge badge-pill px-3 py-1">Estado</span>
                        <button type="button" id="btnCloseFlashCard" class="btn btn-sm btn-icon-close" title="Cerrar ficha informativa (ESC)" aria-label="Cerrar ficha">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>

                <div class="card-body flash-card-body p-3 p-md-4">
                    <!-- Banner de Demostración Identificada cuando no hay hardware en vivo -->
                    <div id="fcDemoAlert" class="alert alert-warning py-1 px-2 mb-3 small d-none">
                        <i class="fas fa-info-circle mr-1"></i> <strong>Modo Demostración:</strong> Lectura generada para simulación de telemetría (hardware físico no conectado en vivo).
                    </div>

                    <!-- Bloque Principal de Última Medición y Umbrales -->
                    <div class="metric-highlight-box p-3 mb-3 rounded-lg text-center">
                        <span class="metric-label text-muted small text-uppercase letter-spacing">Última Medición Registrada</span>
                        <div class="d-flex align-items-baseline justify-content-center gap-2 my-1">
                            <span id="fcValorActual" class="metric-huge-val font-weight-bold">0.00</span>
                            <span id="fcUnidad" class="metric-unit font-weight-bold text-muted">ppm</span>
                        </div>
                        <div class="d-flex justify-content-around flex-wrap small text-muted px-2 pt-2 border-top border-dark mt-2" style="gap: 8px;">
                            <span>Mínimo permitido: <strong id="fcUmbralMin" class="text-white">0</strong></span>
                            <span>Umbral advertencia: <strong id="fcUmbralAdv" class="text-warning">18</strong></span>
                            <span>Máximo permitido: <strong id="fcUmbralMax" class="text-danger">25</strong></span>
                        </div>
                    </div>

                    <!-- Gráfico Vectorial SVG Interactivo de Comportamiento Histórico -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap">
                            <span class="small font-weight-bold text-muted">
                                <i class="fas fa-chart-line mr-1 text-info"></i> Comportamiento Histórico de Últimas Mediciones
                            </span>
                            <span class="small text-muted font-italic" id="fcChartSubtitle">Tendencia reciente</span>
                        </div>
                        <div class="chart-wrapper rounded-lg p-2" style="background: rgba(0,0,0,0.35); border: 1px solid rgba(255,255,255,0.1);">
                            <svg id="fcSvgChart" viewBox="0 0 620 150" class="w-100" style="height: 150px; overflow: visible;" role="img" aria-label="Gráfica de lecturas recientes"></svg>
                            <div class="d-flex justify-content-between small text-muted px-1 mt-1 font-size-xs flex-wrap">
                                <span id="fcChartFirstTime">Inicio</span>
                                <span>
                                    <span class="text-warning mr-2" id="fcChartWarnLabel">-- Adv.</span>
                                    <span class="text-danger" id="fcChartThresholdLabel">-- Límite máx.</span>
                                </span>
                                <span id="fcChartLastTime">Ahora</span>
                            </div>
                        </div>
                    </div>

                    <!-- Información Adicional en 2 Columnas en Escritorio -->
                    <div class="flash-card-specs mb-3">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="spec-row">
                                    <span class="spec-label"><i class="fas fa-tag mr-1 text-muted"></i> Nombre del sensor:</span>
                                    <span id="fcNombre" class="spec-val font-weight-600">—</span>
                                </div>
                                <div class="spec-row">
                                    <span class="spec-label"><i class="fas fa-layer-group mr-1 text-muted"></i> Nivel de mina:</span>
                                    <span id="fcNivel" class="spec-val font-weight-bold text-info">—</span>
                                </div>
                                <div class="spec-row">
                                    <span class="spec-label"><i class="fas fa-dungeon mr-1 text-muted"></i> Galería / Labor:</span>
                                    <span id="fcGaleria" class="spec-val font-weight-600">—</span>
                                </div>
                                <div class="spec-row">
                                    <span class="spec-label"><i class="fas fa-map-marker-alt mr-1 text-muted"></i> Ubicación:</span>
                                    <span id="fcUbicacion" class="spec-val">—</span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="spec-row">
                                    <span class="spec-label"><i class="fas fa-calendar-alt mr-1 text-muted"></i> Fecha instalación:</span>
                                    <span id="fcFechaInstalacion" class="spec-val">—</span>
                                </div>
                                <div class="spec-row">
                                    <span class="spec-label"><i class="fas fa-clock mr-1 text-muted"></i> Última comunicación:</span>
                                    <span id="fcUltimaCom" class="spec-val font-weight-bold">—</span>
                                </div>
                                <div class="spec-row">
                                    <span class="spec-label"><i class="fas fa-satellite-dish mr-1 text-muted"></i> Estado conexión:</span>
                                    <span id="fcEstadoConexion" class="spec-val">—</span>
                                </div>
                                <div class="spec-row">
                                    <span class="spec-label"><i class="fas fa-power-off mr-1 text-muted"></i> Estado operativo:</span>
                                    <span id="fcEstadoOperativo" class="spec-val">—</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Historial Reciente de Mediciones (Tabla Plegable) -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small font-weight-bold text-muted">
                                <i class="fas fa-history mr-1 text-primary"></i> Historial de Lecturas
                            </span>
                            <button type="button" class="btn btn-link btn-sm p-0 text-info" id="btnToggleHistory">
                                Ver historial (<span id="fcHistoryCount">0</span>)
                            </button>
                        </div>
                        <div id="fcHistoryWrapper" class="d-none">
                            <div class="table-responsive rounded-lg" style="max-height: 150px; overflow-y: auto; border: 1px solid rgba(255,255,255,0.08);">
                                <table class="table table-sm table-dark table-hover mb-0 font-size-xs">
                                    <thead>
                                        <tr>
                                            <th>Fecha y Hora</th>
                                            <th class="text-right">Valor Registrado</th>
                                        </tr>
                                    </thead>
                                    <tbody id="fcHistoryTableBody">
                                        <!-- Filas dinámicas -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Botones de Acción de la Ficha -->
                    <div class="d-flex gap-2 pt-2 border-top border-dark flex-wrap">
                        <a id="btnVerSensoresModulo" href="{{ route('sensors.index') }}" class="btn btn-info btn-sm flex-fill font-weight-bold m-0">
                            <i class="fas fa-chart-bar mr-1"></i> Ver Telemetría Completa
                        </a>
                        <button type="button" id="btnConsultarHistorialModal" class="btn btn-outline-primary btn-sm flex-fill font-weight-bold m-0">
                            <i class="fas fa-file-alt mr-1"></i> Ficha Ampliada
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Información Ampliada para el Sensor Seleccionado -->
<div class="modal fade" id="sensorExpandedModal" tabindex="-1" role="dialog" aria-labelledby="sensorExpandedModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title" id="sensorExpandedModalLabel">
                    <i class="fas fa-microchip text-primary mr-1"></i> Ficha Técnica Integral del Sensor
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <h6 class="text-info font-weight-bold mb-2">Identificación de Hardware</h6>
                        <ul class="list-group list-group-flush bg-transparent">
                            <li class="list-group-item bg-transparent text-white-50 border-secondary d-flex justify-content-between px-0">
                                <span>Device ID:</span> <strong id="modalDeviceId" class="text-white">—</strong>
                            </li>
                            <li class="list-group-item bg-transparent text-white-50 border-secondary d-flex justify-content-between px-0">
                                <span>Nombre asignado:</span> <strong id="modalNombre" class="text-white">—</strong>
                            </li>
                            <li class="list-group-item bg-transparent text-white-50 border-secondary d-flex justify-content-between px-0">
                                <span>Tipo de sensor:</span> <strong id="modalTipo" class="text-info">—</strong>
                            </li>
                            <li class="list-group-item bg-transparent text-white-50 border-secondary d-flex justify-content-between px-0">
                                <span>Categoría:</span> <span id="modalCategoria" class="text-white">—</span>
                            </li>
                            <li class="list-group-item bg-transparent text-white-50 border-secondary d-flex justify-content-between px-0">
                                <span>Fecha de instalación:</span> <span id="modalInstalacion" class="text-white">—</span>
                            </li>
                        </ul>
                    </div>
                    <div class="col-md-6 mb-3">
                        <h6 class="text-info font-weight-bold mb-2">Ubicación y Parámetros Operativos</h6>
                        <ul class="list-group list-group-flush bg-transparent">
                            <li class="list-group-item bg-transparent text-white-50 border-secondary d-flex justify-content-between px-0">
                                <span>Nivel subterráneo:</span> <strong id="modalNivel" class="text-white">—</strong>
                            </li>
                            <li class="list-group-item bg-transparent text-white-50 border-secondary d-flex justify-content-between px-0">
                                <span>Galería:</span> <strong id="modalGaleria" class="text-white">—</strong>
                            </li>
                            <li class="list-group-item bg-transparent text-white-50 border-secondary d-flex justify-content-between px-0">
                                <span>Progresiva / Separación:</span> <span id="modalSeparacion" class="text-white">—</span>
                            </li>
                            <li class="list-group-item bg-transparent text-white-50 border-secondary d-flex justify-content-between px-0">
                                <span>Rango permitido:</span> <span id="modalRango" class="text-white">—</span>
                            </li>
                            <li class="list-group-item bg-transparent text-white-50 border-secondary d-flex justify-content-between px-0">
                                <span>Estado de riesgo:</span> <span id="modalRiesgo" class="badge">—</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="alert alert-secondary py-2 px-3 small border-0 mb-0" style="background: rgba(255,255,255,0.06);">
                    <strong>Criterio Normativo:</strong> Los umbrales de seguridad están configurados para generar alertas tempranas y prevenir intoxicaciones, colapsos por vibración o emergencias médicas en labor minera.
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
/* ==========================================================================
   DISEÑO PROFESIONAL MAPA 2D Y TARJETAS INTERACTIVAS (FLASH CARDS)
   ========================================================================== */

.filter-panel-card {
    background: linear-gradient(135deg, rgba(15, 23, 42, 0.95), rgba(30, 41, 59, 0.95));
    border: 1px solid rgba(255,255,255,0.12);
    border-radius: 12px;
}

.map-filter-select {
    background-color: #0f172a;
    color: #e2e8f0;
    border: 1px solid rgba(148, 163, 184, 0.3);
    border-radius: 6px;
    font-size: 0.82rem;
    height: 31px;
    min-width: 140px;
}

.map-filter-select:focus {
    background-color: #1e293b;
    color: #fff;
    border-color: #38bdf8;
    box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.25);
}

.map-card {
    background: transparent;
}

.mine-map {
    position: relative;
    border: 1px solid rgba(255,255,255,0.18);
    border-radius: 14px;
    padding: 24px 26px 26px 48px;
    background: radial-gradient(circle at top, rgba(120, 144, 156, 0.28), transparent 60%),
                radial-gradient(circle at bottom, rgba(30, 41, 59, 0.45), transparent 60%),
                linear-gradient(135deg, #050b18, #050b20 45%, #02040a);
    overflow: hidden;
    min-height: 480px;
    box-shadow: inset 0 0 40px rgba(0,0,0,0.85);
}

.mine-map::before {
    /* Pozo vertical principal de mina */
    content: '';
    position: absolute;
    left: 20px;
    top: 20px;
    bottom: 20px;
    width: 8px;
    border-radius: 4px;
    background: linear-gradient(to bottom, #38bdf8, #94a3b8 40%, #475569);
    box-shadow: 0 0 16px rgba(56, 189, 248, 0.5);
    z-index: 2;
}

.mine-map::after {
    /* Rejilla de coordenadas de mina */
    content: '';
    position: absolute;
    inset: 0;
    background-image:
        linear-gradient(to right, rgba(255,255,255,0.035) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(255,255,255,0.035) 1px, transparent 1px);
    background-size: 40px 36px;
    opacity: 0.75;
    pointer-events: none;
}

.mine-level {
    position: relative;
    margin-bottom: 24px;
    padding-left: 26px;
    z-index: 3;
}

.mine-level::before {
    /* Guía transversal que une el pozo vertical con el nivel */
    content: '';
    position: absolute;
    left: -18px;
    top: 18px;
    width: 32px;
    height: 2px;
    background: linear-gradient(to right, #38bdf8, #60a5fa);
    box-shadow: 0 0 8px rgba(56, 189, 248, 0.6);
}

.level-label {
    font-weight: 700;
    margin-bottom: 8px;
    color: #e2e8f0;
}

.level-pill {
    display: inline-flex;
    align-items: center;
    padding: 5px 12px;
    border-radius: 999px;
    background: linear-gradient(135deg, #1e293b, #0f172a);
    border: 1px solid rgba(56, 189, 248, 0.6);
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #f1f5f9;
    box-shadow: 0 4px 12px rgba(0,0,0,0.4);
}

.level-track {
    border-left: 2px dashed rgba(56, 189, 248, 0.45);
    padding-left: 20px;
    margin-left: 6px;
}

.gallery {
    margin-bottom: 14px;
    padding: 10px 14px 12px;
    border-radius: 10px;
    background: linear-gradient(90deg, rgba(30, 41, 59, 0.7) 0%, rgba(15, 23, 42, 0.4) 100%);
    border: 1px solid rgba(255,255,255,0.07);
    transition: all 0.25s ease;
}

.gallery:hover {
    border-color: rgba(56, 189, 248, 0.35);
    background: linear-gradient(90deg, rgba(30, 41, 59, 0.85) 0%, rgba(15, 23, 42, 0.6) 100%);
}

.gallery-name {
    font-weight: 600;
    color: #f8fafc;
    font-size: 0.92rem;
}

.sensor-row {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
}

/* ==========================================================================
   NODOS DE SENSOR INTERACTIVOS EN EL MAPA
   ========================================================================== */
.sensor-node {
    position: relative;
    border: none;
    outline: none;
    padding: 5px 10px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 4px 8px rgba(0,0,0,0.4);
    min-width: 68px;
    height: 32px;
}

.sensor-node:hover {
    transform: translateY(-2px) scale(1.05);
    box-shadow: 0 6px 14px rgba(0,0,0,0.6);
}

.sensor-node:focus {
    outline: none;
}

/* Estados por Nivel de Riesgo Normativo */
.sensor-node.normal {
    background: linear-gradient(135deg, #10b981, #059669);
    color: #ffffff;
    border: 1px solid #34d399;
}
.sensor-node.normal:hover {
    box-shadow: 0 0 16px rgba(16, 185, 129, 0.7);
}

.sensor-node.advertencia {
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: #ffffff;
    border: 1px solid #fbbf24;
}
.sensor-node.advertencia:hover {
    box-shadow: 0 0 16px rgba(245, 158, 11, 0.7);
}

.sensor-node.critico {
    background: linear-gradient(135deg, #ef4444, #b91c1c);
    color: #ffffff;
    border: 1px solid #f87171;
    animation: pulse-danger 1.8s infinite;
}
.sensor-node.critico:hover {
    box-shadow: 0 0 20px rgba(239, 68, 68, 0.85);
}

.sensor-node.desconectado {
    background: linear-gradient(135deg, #64748b, #475569);
    color: #cbd5e1;
    border: 1px solid #94a3b8;
    opacity: 0.85;
}

/* Sensor Seleccionado Activo */
.sensor-node.is-selected {
    transform: translateY(-3px) scale(1.12);
    box-shadow: 0 0 0 3px #ffffff, 0 0 22px rgba(56, 189, 248, 1) !important;
    z-index: 10;
}

@keyframes pulse-danger {
    0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
    70% { box-shadow: 0 0 0 8px rgba(239, 68, 68, 0); }
    100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
}

/* ==========================================================================
   BADGES DE ESTADO
   ========================================================================== */
.status-badge-normal {
    background-color: rgba(16, 185, 129, 0.2);
    color: #34d399;
    border: 1px solid rgba(52, 211, 153, 0.4);
}
.status-badge-warning {
    background-color: rgba(245, 158, 11, 0.2);
    color: #fbbf24;
    border: 1px solid rgba(251, 191, 36, 0.4);
}
.status-badge-danger {
    background-color: rgba(239, 68, 68, 0.2);
    color: #f87171;
    border: 1px solid rgba(248, 113, 113, 0.4);
}
.status-badge-offline {
    background-color: rgba(148, 163, 184, 0.2);
    color: #cbd5e1;
    border: 1px solid rgba(148, 163, 184, 0.3);
}

/* ==========================================================================
   TARJETA INFORMATIVA FLASH CARD MODAL (CENTRADA EN PANTALLA CON SCROLL PROPIO)
   ========================================================================== */
html.fc-modal-lock,
body.fc-modal-lock,
.main-panel.fc-modal-lock {
    overflow: hidden !important;
    overscroll-behavior: none !important;
}

.fc-modal-overlay {
    position: fixed;
    inset: 0;
    z-index: 3050;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    overflow: hidden;
    overscroll-behavior: contain;
    background: rgba(3, 7, 18, 0.72);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    animation: fcOverlayFadeIn 0.2s ease-out;
}

.card.flash-card,
.flash-card {
    width: 100%;
    max-width: 720px;
    max-height: 88vh !important;
    display: flex !important;
    flex-direction: column !important;
    background: linear-gradient(155deg, #0b1120 0%, #131c31 62%, #17153b 100%);
    border: 1px solid rgba(168, 85, 247, 0.42) !important;
    border-radius: 16px;
    color: #f8fafc;
    box-shadow: 0 28px 65px rgba(0, 0, 0, 0.85), 0 0 0 1px rgba(56, 189, 248, 0.22);
    overflow: hidden !important;
    animation: fcCardScaleIn 0.24s cubic-bezier(0.16, 1, 0.3, 1);
    margin: 0 !important;
}

.flash-card-header {
    background: linear-gradient(135deg, #9d174d 0%, #6d28d9 52%, #1d4ed8 100%);
    border-bottom: 1px solid rgba(255, 255, 255, 0.14);
    padding: 14px 20px;
    flex-shrink: 0;
}

.card .card-body.flash-card-body,
.flash-card-body {
    flex: 1 1 auto !important;
    min-height: 0 !important;
    overflow-y: auto !important;
    overflow-x: hidden !important;
    overscroll-behavior-y: contain !important;
    -webkit-overflow-scrolling: touch;
    scrollbar-width: thin;
    scrollbar-color: rgba(139, 92, 246, 0.6) rgba(15, 23, 42, 0.6);
}

.flash-card-body::-webkit-scrollbar {
    width: 7px;
}

.flash-card-body::-webkit-scrollbar-track {
    background: rgba(15, 23, 42, 0.6);
}

.flash-card-body::-webkit-scrollbar-thumb {
    background: rgba(139, 92, 246, 0.65);
    border-radius: 6px;
}

.flash-card-body::-webkit-scrollbar-thumb:hover {
    background: rgba(56, 189, 248, 0.85);
}

@keyframes fcOverlayFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

@keyframes fcCardScaleIn {
    from {
        opacity: 0;
        transform: scale(0.93) translateY(10px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

@media (max-width: 768px) {
    .fc-modal-overlay {
        padding: 12px;
    }
    .flash-card {
        max-width: 96vw;
        max-height: 92vh;
    }
}

@media (max-width: 576px) {
    .fc-modal-overlay {
        padding: 6px;
    }
    .flash-card {
        max-width: 100%;
        max-height: 95vh;
        border-radius: 12px;
    }
}

.fc-type-avatar {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: rgba(56, 189, 248, 0.15);
    border: 1px solid rgba(56, 189, 248, 0.4);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #38bdf8;
    font-size: 1rem;
}

.btn-icon-close {
    background: transparent;
    border: none;
    color: #94a3b8;
    font-size: 1.1rem;
    cursor: pointer;
    padding: 4px 8px;
    border-radius: 6px;
    transition: all 0.15s ease;
}

.btn-icon-close:hover {
    color: #fff;
    background: rgba(255,255,255,0.1);
}

.metric-highlight-box {
    background: linear-gradient(135deg, rgba(15, 23, 42, 0.9), rgba(30, 41, 59, 0.7));
    border: 1px solid rgba(255,255,255,0.09);
}

.metric-huge-val {
    font-size: 2.3rem;
    line-height: 1;
    color: #f8fafc;
}

.metric-unit {
    font-size: 1.05rem;
}

.flash-card-specs {
    background: rgba(0, 0, 0, 0.25);
    border-radius: 8px;
    padding: 6px 12px;
    border: 1px solid rgba(255,255,255,0.05);
}

.spec-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 5px 0;
    font-size: 0.81rem;
    border-bottom: 1px solid rgba(255,255,255,0.04);
}

.spec-row:last-child {
    border-bottom: none;
}

.spec-label {
    color: #94a3b8;
}

.spec-val {
    color: #f1f5f9;
    text-align: right;
    max-width: 60%;
}

.font-size-xs {
    font-size: 0.72rem;
}

.font-weight-600 {
    font-weight: 600;
}

.letter-spacing {
    letter-spacing: 0.05em;
}

/* Transición suave al abrir o cerrar el panel */
.transition-all {
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Sensor atenuado por filtro */
.sensor-node.filter-dimmed {
    opacity: 0.18;
    filter: grayscale(80%);
    pointer-events: none;
}

.gallery.filter-dimmed {
    opacity: 0.25;
}

.mine-level.filter-dimmed {
    opacity: 0.25;
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Elementos del DOM
    const mapCol = document.getElementById('mapContainerCol');
    const detailPanel = document.getElementById('sensorDetailPanel');
    const btnClose = document.getElementById('btnCloseFlashCard');
    const btnToggleHistory = document.getElementById('btnToggleHistory');
    const historyWrapper = document.getElementById('fcHistoryWrapper');
    const btnResetFilters = document.getElementById('btnResetFilters');

    // Filtros
    const filterTipo = document.getElementById('filterTipo');
    const filterNivel = document.getElementById('filterNivel');
    const filterGaleria = document.getElementById('filterGaleria');
    const filterOperativo = document.getElementById('filterOperativo');
    const filterRiesgo = document.getElementById('filterRiesgo');

    // Campos de la tarjeta informativa (Flash Card)
    const fcDeviceId = document.getElementById('fcDeviceId');
    const fcHeaderNombre = document.getElementById('fcHeaderNombre');
    const fcHeaderOperativoBadge = document.getElementById('fcHeaderOperativoBadge');
    const fcTipoNombre = document.getElementById('fcTipoNombre');
    const fcTipoIcon = document.getElementById('fcTipoIcon');
    const fcRiesgoBadge = document.getElementById('fcRiesgoBadge');
    const fcDemoAlert = document.getElementById('fcDemoAlert');
    const fcValorActual = document.getElementById('fcValorActual');
    const fcUnidad = document.getElementById('fcUnidad');
    const fcUmbralMin = document.getElementById('fcUmbralMin');
    const fcUmbralAdv = document.getElementById('fcUmbralAdv');
    const fcUmbralMax = document.getElementById('fcUmbralMax');
    const fcNombre = document.getElementById('fcNombre');
    const fcNivel = document.getElementById('fcNivel');
    const fcGaleria = document.getElementById('fcGaleria');
    const fcUbicacion = document.getElementById('fcUbicacion');
    const fcFechaInstalacion = document.getElementById('fcFechaInstalacion');
    const fcUltimaCom = document.getElementById('fcUltimaCom');
    const fcEstadoConexion = document.getElementById('fcEstadoConexion');
    const fcEstadoOperativo = document.getElementById('fcEstadoOperativo');
    const fcSvgChart = document.getElementById('fcSvgChart');
    const fcChartFirstTime = document.getElementById('fcChartFirstTime');
    const fcChartLastTime = document.getElementById('fcChartLastTime');
    const fcChartWarnLabel = document.getElementById('fcChartWarnLabel');
    const fcChartThresholdLabel = document.getElementById('fcChartThresholdLabel');
    const fcHistoryCount = document.getElementById('fcHistoryCount');
    const fcHistoryTableBody = document.getElementById('fcHistoryTableBody');
    const btnModalFicha = document.getElementById('btnConsultarHistorialModal');
    const flashCardDialog = document.getElementById('flashCardDialog');
    const flashCardBody = flashCardDialog ? flashCardDialog.querySelector('.flash-card-body') : null;
    const mainPanel = document.querySelector('.main-panel');

    let savedWindowScrollY = 0;
    let savedMainPanelScrollTop = 0;

    // Mover el overlay directamente al body para aislarlo de contenedores con transform o PerfectScrollbar
    if (detailPanel && detailPanel.parentElement !== document.body) {
        document.body.appendChild(detailPanel);
    }

    function lockBackgroundScroll() {
        savedWindowScrollY = window.scrollY || window.pageYOffset || 0;
        savedMainPanelScrollTop = mainPanel ? mainPanel.scrollTop : 0;
        document.documentElement.classList.add('fc-modal-lock');
        document.body.classList.add('fc-modal-lock');
        if (mainPanel) {
            mainPanel.classList.add('fc-modal-lock');
        }
    }

    function unlockBackgroundScroll() {
        document.documentElement.classList.remove('fc-modal-lock');
        document.body.classList.remove('fc-modal-lock');
        if (mainPanel) {
            mainPanel.classList.remove('fc-modal-lock');
            mainPanel.scrollTop = savedMainPanelScrollTop;
        }
        window.scrollTo(0, savedWindowScrollY);
    }

    // Modal de Información Ampliada
    const modalDeviceId = document.getElementById('modalDeviceId');
    const modalNombre = document.getElementById('modalNombre');
    const modalTipo = document.getElementById('modalTipo');
    const modalCategoria = document.getElementById('modalCategoria');
    const modalInstalacion = document.getElementById('modalInstalacion');
    const modalNivel = document.getElementById('modalNivel');
    const modalGaleria = document.getElementById('modalGaleria');
    const modalSeparacion = document.getElementById('modalSeparacion');
    const modalRango = document.getElementById('modalRango');
    const modalRiesgo = document.getElementById('modalRiesgo');

    // Colección de todos los sensores en memoria
    const sensorNodes = Array.from(document.querySelectorAll('.sensor-node'));
    const enrichedMap = @json($enrichedSensors->keyBy('id'));
    let currentActiveSensor = null;

    // 2. Función para seleccionar e interactuar con un sensor
    function selectSensor(sensorId) {
        const sensorData = enrichedMap[sensorId];
        if (!sensorData) return;

        currentActiveSensor = sensorData;

        // Resaltar visualmente el sensor seleccionado en el mapa sin desplazar ni redimensionar el mapa
        sensorNodes.forEach(node => {
            if (parseInt(node.getAttribute('data-sensor-id')) === parseInt(sensorId)) {
                node.classList.add('is-selected');
            } else {
                node.classList.remove('is-selected');
            }
        });

        // Abrir Flash Card Modal centrada por encima del mapa y bloquear el scroll del fondo
        detailPanel.classList.remove('d-none');
        lockBackgroundScroll();
        if (flashCardBody) {
            flashCardBody.scrollTop = 0;
        }

        // Poblar datos en la tarjeta
        populateFlashCard(sensorData);

        // Consultar telemetría fresca vía endpoint para graficar historial detallado
        fetch(`/business-flow/mine-2d/sensor/${sensorId}`)
            .then(res => res.json())
            .then(data => {
                if (data.success && data.sensor) {
                    populateFlashCard(data.sensor);
                }
            })
            .catch(err => console.warn('Cargando telemetría local consolidada:', err));
    }

    // 3. Poblar Tarjeta Informativa (Flash Card)
    function populateFlashCard(s) {
        fcDeviceId.textContent = s.device_id;
        if (fcHeaderNombre) {
            fcHeaderNombre.textContent = s.nombre || s.device_id;
        }
        if (fcHeaderOperativoBadge) {
            fcHeaderOperativoBadge.textContent = s.activo ? 'Operativo: Activo' : 'Operativo: Inactivo';
            fcHeaderOperativoBadge.className = s.activo ? 'badge badge-success' : 'badge badge-secondary';
        }
        fcTipoNombre.textContent = `${s.tipo_nombre} · ${s.tipo_categoria || ''}`;
        fcTipoIcon.className = s.tipo_icono || 'fas fa-microchip';

        // Badge de Riesgo y Estado
        fcRiesgoBadge.textContent = s.riesgo_etiqueta;
        fcRiesgoBadge.className = 'badge badge-pill px-2 py-1';
        if (s.riesgo_nivel === 'normal') {
            fcRiesgoBadge.classList.add('status-badge-normal');
        } else if (s.riesgo_nivel === 'advertencia') {
            fcRiesgoBadge.classList.add('status-badge-warning');
        } else if (s.riesgo_nivel === 'critico') {
            fcRiesgoBadge.classList.add('status-badge-danger');
        } else {
            fcRiesgoBadge.classList.add('status-badge-offline');
        }

        // Alerta de Demostración
        if (s.is_demo) {
            fcDemoAlert.classList.remove('d-none');
        } else {
            fcDemoAlert.classList.add('d-none');
        }

        // Métricas
        fcValorActual.textContent = s.valor_actual_formateado;
        fcValorActual.style.color = s.color_hex;
        fcUnidad.textContent = s.unidad;
        fcUmbralMin.textContent = `${s.umbral_min} ${s.unidad}`;
        fcUmbralAdv.textContent = `${s.umbral_adv} ${s.unidad}`;
        fcUmbralMax.textContent = `${s.umbral_max} ${s.unidad}`;

        // Especificaciones
        fcNombre.textContent = s.nombre;
        fcNivel.textContent = s.nivel !== 'Sin nivel' ? `Nivel ${s.nivel}` : 'Sin nivel';
        fcGaleria.textContent = s.galeria_nombre;
        fcUbicacion.textContent = s.ubicacion_texto;
        fcFechaInstalacion.textContent = s.fecha_instalacion;
        fcUltimaCom.textContent = s.ultima_comunicacion;
        fcEstadoConexion.innerHTML = s.estado_conexion === 'conectado_en_linea' 
            ? '<span class="text-success font-weight-bold"><i class="fas fa-wifi mr-1"></i> En línea</span>'
            : (s.is_demo ? '<span class="text-warning"><i class="fas fa-flask mr-1"></i> Demo Activa</span>' : '<span class="text-muted"><i class="fas fa-times-circle mr-1"></i> Desconectado</span>');
        fcEstadoOperativo.innerHTML = s.activo 
            ? '<span class="badge badge-success">Activo</span>' 
            : '<span class="badge badge-secondary">Inactivo</span>';

        // Renderizar Gráfico de Comportamiento Vectorial SVG
        renderSvgChart(s);

        // Poblar Tabla de Historial
        const historyList = s.historial || [];
        fcHistoryCount.textContent = historyList.length;
        fcHistoryTableBody.innerHTML = '';
        if (historyList.length > 0) {
            historyList.forEach(item => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td class="text-white-50">${item.fecha}</td>
                    <td class="text-right font-weight-bold" style="color: ${item.valor > s.umbral_max ? '#ef4444' : (item.valor >= s.umbral_adv ? '#f59e0b' : '#10b981')}">
                        ${item.valor} ${s.unidad}
                    </td>
                `;
                fcHistoryTableBody.appendChild(tr);
            });
        } else {
            fcHistoryTableBody.innerHTML = '<tr><td colspan="2" class="text-center text-muted py-2">Sin historial disponible</td></tr>';
        }

        // Datos para el Modal Ampliado
        modalDeviceId.textContent = s.device_id;
        modalNombre.textContent = s.nombre;
        modalTipo.textContent = s.tipo_nombre;
        modalCategoria.textContent = s.tipo_categoria || 'Estándar';
        modalInstalacion.textContent = s.fecha_instalacion;
        modalNivel.textContent = s.nivel !== 'Sin nivel' ? `Nivel ${s.nivel}` : 'Sin nivel';
        modalGaleria.textContent = s.galeria_nombre;
        modalSeparacion.textContent = s.separacion_m ? `${s.separacion_m} metros en galería` : 'No especificada';
        modalRango.textContent = `Min: ${s.umbral_min} ${s.unidad} · Max: ${s.umbral_max} ${s.unidad}`;
        modalRiesgo.className = `badge ${fcRiesgoBadge.className}`;
        modalRiesgo.textContent = s.riesgo_etiqueta;
    }

    // 4. Renderizado SVG Vectorial del Comportamiento Reciente
    function renderSvgChart(s) {
        fcSvgChart.innerHTML = '';
        const history = s.historial || [];
        const W = 620;
        const H = 150;
        const padX = 18;
        const padY = 18;
        const plotW = W - padX * 2;
        const plotH = H - padY * 2;

        if (history.length === 0) {
            const text = document.createElementNS('http://www.w3.org/2000/svg', 'text');
            text.setAttribute('x', W / 2);
            text.setAttribute('y', H / 2);
            text.setAttribute('text-anchor', 'middle');
            text.setAttribute('fill', '#64748b');
            text.setAttribute('font-size', '12');
            text.textContent = 'Sin historial de lecturas recientes';
            fcSvgChart.appendChild(text);
            return;
        }

        fcChartFirstTime.textContent = history[history.length - 1].fecha || 'T - N';
        fcChartLastTime.textContent = history[0].fecha || 'Ahora';
        if (fcChartWarnLabel) {
            fcChartWarnLabel.textContent = `Adv: ${s.umbral_adv} ${s.unidad}`;
        }
        fcChartThresholdLabel.textContent = `Máx: ${s.umbral_max} ${s.unidad}`;

        // Obtener rango de escala
        const values = history.map(h => parseFloat(h.valor));
        const maxVal = Math.max(Math.max(...values) * 1.15, s.umbral_max * 1.08);
        const minVal = Math.min(Math.min(...values) * 0.85, s.umbral_min);
        const span = Math.max(0.1, maxVal - minVal);

        const getY = (val) => padY + (1 - (val - minVal) / span) * plotH;
        const getX = (idx, total) => padX + (idx / Math.max(1, total - 1)) * plotW;

        // Línea punteada de umbral de advertencia
        const warnY = getY(s.umbral_adv);
        if (warnY >= padY && warnY <= H - padY) {
            const wLine = document.createElementNS('http://www.w3.org/2000/svg', 'line');
            wLine.setAttribute('x1', padX);
            wLine.setAttribute('y1', warnY);
            wLine.setAttribute('x2', W - padX);
            wLine.setAttribute('y2', warnY);
            wLine.setAttribute('stroke', '#f59e0b');
            wLine.setAttribute('stroke-dasharray', '4 4');
            wLine.setAttribute('stroke-width', '1.2');
            wLine.setAttribute('opacity', '0.75');
            fcSvgChart.appendChild(wLine);
        }

        // Línea punteada de umbral máximo crítico
        const thresholdY = getY(s.umbral_max);
        if (thresholdY >= padY && thresholdY <= H - padY) {
            const tLine = document.createElementNS('http://www.w3.org/2000/svg', 'line');
            tLine.setAttribute('x1', padX);
            tLine.setAttribute('y1', thresholdY);
            tLine.setAttribute('x2', W - padX);
            tLine.setAttribute('y2', thresholdY);
            tLine.setAttribute('stroke', '#ef4444');
            tLine.setAttribute('stroke-dasharray', '5 3');
            tLine.setAttribute('stroke-width', '1.4');
            tLine.setAttribute('opacity', '0.85');
            fcSvgChart.appendChild(tLine);
        }

        // Revertir para orden cronológico (izquierda a derecha)
        const chronological = [...history].reverse();
        const total = chronological.length;

        // Puntos de la curva
        const points = chronological.map((item, idx) => {
            const x = getX(idx, total);
            const y = getY(parseFloat(item.valor));
            return { x, y, val: parseFloat(item.valor), fecha: item.fecha };
        });

        // Polilínea
        const polyPoints = points.map(p => `${p.x.toFixed(1)},${p.y.toFixed(1)}`).join(' ');
        const polyline = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
        polyline.setAttribute('points', polyPoints);
        polyline.setAttribute('fill', 'none');
        polyline.setAttribute('stroke', s.color_hex);
        polyline.setAttribute('stroke-width', '2.5');
        polyline.setAttribute('stroke-linecap', 'round');
        polyline.setAttribute('stroke-linejoin', 'round');
        fcSvgChart.appendChild(polyline);

        // Puntos individuales con tooltip
        points.forEach((p, idx) => {
            const circle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
            circle.setAttribute('cx', p.x);
            circle.setAttribute('cy', p.y);
            circle.setAttribute('r', idx === points.length - 1 ? '5' : '3.5');
            circle.setAttribute('fill', p.val > s.umbral_max ? '#ef4444' : (p.val >= s.umbral_adv ? '#f59e0b' : '#10b981'));
            circle.setAttribute('stroke', '#0f172a');
            circle.setAttribute('stroke-width', '1.5');

            const title = document.createElementNS('http://www.w3.org/2000/svg', 'title');
            title.textContent = `${p.val} ${s.unidad} (${p.fecha})`;
            circle.appendChild(title);

            fcSvgChart.appendChild(circle);
        });
    }

    // 5. Cerrar Tarjeta Informativa Modal (restaura el scroll normal de la página y mantiene resaltado el sensor)
    function closeFlashCard() {
        detailPanel.classList.add('d-none');
        unlockBackgroundScroll();
    }

    // 6. Aplicar Filtros Dinámicos
    function applyFilters() {
        const valTipo = filterTipo.value;
        const valNivel = filterNivel.value;
        const valGaleria = filterGaleria.value;
        const valOperativo = filterOperativo.value;
        const valRiesgo = filterRiesgo.value;

        let visibleCount = 0;
        let normalCount = 0;
        let advertenciaCount = 0;
        let criticoCount = 0;
        let offlineCount = 0;

        sensorNodes.forEach(node => {
            const sTipo = node.getAttribute('data-tipo');
            const sNivel = node.getAttribute('data-nivel');
            const sGaleria = node.getAttribute('data-galeria-id');
            const sOperativo = node.getAttribute('data-operativo');
            const sRiesgo = node.getAttribute('data-riesgo');

            let match = true;
            if (valTipo !== 'all' && sTipo !== valTipo) match = false;
            if (valNivel !== 'all' && sNivel !== valNivel) match = false;
            if (valGaleria !== 'all' && sGaleria !== valGaleria) match = false;
            if (valOperativo !== 'all' && sOperativo !== valOperativo) match = false;
            if (valRiesgo !== 'all' && sRiesgo !== valRiesgo) match = false;

            if (match) {
                node.classList.remove('filter-dimmed');
                visibleCount++;
                if (sRiesgo === 'normal') normalCount++;
                else if (sRiesgo === 'advertencia') advertenciaCount++;
                else if (sRiesgo === 'critico') criticoCount++;
                else offlineCount++;
            } else {
                node.classList.add('filter-dimmed');
            }
        });

        // Actualizar contadores del resumen
        document.getElementById('countTotal').textContent = visibleCount;
        document.getElementById('countNormal').textContent = normalCount;
        document.getElementById('countAdvertencia').textContent = advertenciaCount;
        document.getElementById('countCritico').textContent = criticoCount;
        document.getElementById('countOffline').textContent = offlineCount;

        // Ocultar galerías si todos sus sensores están filtrados
        document.querySelectorAll('.gallery').forEach(gal => {
            const allSensors = gal.querySelectorAll('.sensor-node');
            const dimmedSensors = gal.querySelectorAll('.sensor-node.filter-dimmed');
            if (allSensors.length > 0 && allSensors.length === dimmedSensors.length) {
                gal.classList.add('filter-dimmed');
            } else {
                gal.classList.remove('filter-dimmed');
            }
        });
    }

    function resetFilters() {
        filterTipo.value = 'all';
        filterNivel.value = 'all';
        filterGaleria.value = 'all';
        filterOperativo.value = 'all';
        filterRiesgo.value = 'all';
        applyFilters();
    }

    // 7. Asignación de Eventos
    sensorNodes.forEach(node => {
        node.addEventListener('click', function () {
            const sensorId = this.getAttribute('data-sensor-id');
            selectSensor(sensorId);
        });
    });

    btnClose.addEventListener('click', closeFlashCard);

    // Cerrar al hacer clic en el fondo oscuro (overlay) fuera de la tarjeta
    detailPanel.addEventListener('click', function (e) {
        if (e.target === detailPanel) {
            closeFlashCard();
        }
    });

    // Evitar que los clics dentro de la tarjeta cierren accidentalmente el modal
    if (flashCardDialog) {
        flashCardDialog.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    }

    // Control de rueda del mouse (wheel) y gestos táctiles para que SOLO se desplace el interior de la Flash Card
    detailPanel.addEventListener('wheel', function (e) {
        e.stopPropagation();
        if (!flashCardBody) {
            e.preventDefault();
            return;
        }

        // Si el cursor está fuera de la tarjeta (sobre el overlay oscuro), bloquear por completo el scroll
        if (!flashCardDialog.contains(e.target)) {
            e.preventDefault();
            return;
        }

        // Si el cursor está sobre el encabezado de la tarjeta, redirigir el desplazamiento al cuerpo interno
        if (!flashCardBody.contains(e.target)) {
            e.preventDefault();
            flashCardBody.scrollTop += e.deltaY;
            return;
        }

        // Si el cursor está dentro de una sub-tabla desplazable (ej. historial desplegado) que aún puede desplazarse, permitir su scroll
        const innerScrollable = e.target.closest('.table-responsive');
        if (innerScrollable && innerScrollable.scrollHeight > innerScrollable.clientHeight) {
            const atTop = innerScrollable.scrollTop <= 0 && e.deltaY < 0;
            const atBottom = (innerScrollable.scrollTop + innerScrollable.clientHeight >= innerScrollable.scrollHeight - 1) && e.deltaY > 0;
            if (!atTop && !atBottom) {
                return;
            }
        }

        // Evitar que el scroll se propague al documento cuando el cuerpo de la tarjeta llegue al tope superior o inferior
        const bodyCanScroll = flashCardBody.scrollHeight > flashCardBody.clientHeight;
        if (!bodyCanScroll) {
            e.preventDefault();
            return;
        }

        const bodyAtTop = flashCardBody.scrollTop <= 0 && e.deltaY < 0;
        const bodyAtBottom = (flashCardBody.scrollTop + flashCardBody.clientHeight >= flashCardBody.scrollHeight - 1) && e.deltaY > 0;
        if (bodyAtTop || bodyAtBottom) {
            e.preventDefault();
        }
    }, { passive: false });

    detailPanel.addEventListener('touchmove', function (e) {
        e.stopPropagation();
        if (!flashCardBody || !flashCardDialog.contains(e.target)) {
            e.preventDefault();
        }
    }, { passive: false });

    // Cerrar con la tecla ESC
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !detailPanel.classList.contains('d-none')) {
            closeFlashCard();
        }
    });

    btnToggleHistory.addEventListener('click', function () {
        historyWrapper.classList.toggle('d-none');
        this.textContent = historyWrapper.classList.contains('d-none') 
            ? `Ver historial (${fcHistoryCount.textContent})`
            : 'Ocultar historial';
    });

    btnModalFicha.addEventListener('click', function () {
        if (currentActiveSensor) {
            $('#sensorExpandedModal').modal('show');
        }
    });

    [filterTipo, filterNivel, filterGaleria, filterOperativo, filterRiesgo].forEach(sel => {
        sel.addEventListener('change', applyFilters);
    });

    btnResetFilters.addEventListener('click', resetFilters);
});
</script>
@endpush
@endsection
