@extends('layouts.app')
@section('title', 'Dashboard de Sensores')

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header card-header-primary d-flex align-items-center justify-content-between">
                <div>
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-light btn-sm me-2">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                    <h3 class="card-title mb-0 d-inline">
                        <i class="fas fa-chart-line"></i> Dashboard de Sensores
                    </h3>
                </div>
                <div>
                    @if(auth()->user()->hasAnyRole(['administrador-principal', 'administrador-area']))
                        <a href="{{ route('firebase-sensors.create') }}" class="btn btn-success btn-sm me-2">
                            <i class="fas fa-plus"></i> Agregar Sensor
                        </a>
                        <span class="badge badge-success">Panel de Control Completo</span>
                    @else
                        <span class="badge badge-info">Vista de Solo Lectura</span>
                    @endif
                </div>
            </div>
            </div>
            <div class="card-body">
                <!-- Filtros Interactivos -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-filter"></i> Filtros de Monitoreo
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <label class="form-label">Tipo de Sensor</label>
                                        <select id="tipoFilter" class="form-control">
                                            <option value="">Todos</option>
                                            <option value="movimiento_tierra">Movimiento Tierra</option>
                                            <option value="gases_toxicos">Gases Tóxicos</option>
                                            <option value="signos_vitales">Signos Vitales</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Estado</label>
                                        <select id="estadoFilter" class="form-control">
                                            <option value="">Todos</option>
                                            <option value="activo">Activo</option>
                                            <option value="inactivo">Inactivo</option>
                                            <option value="alerta">Con Alerta</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Área</label>
                                        <select id="areaFilter" class="form-control">
                                            <option value="">Todas</option>
                                            @foreach($areas ?? [] as $area)
                                                <option value="{{ $area->id }}">{{ $area->nombre }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Actualizar</label>
                                        <button id="refreshBtn" class="btn btn-primary form-control">
                                            <i class="fas fa-sync-alt"></i> Actualizar Datos
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Estadísticas Claras y Entendibles -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card card-stats">
                            <div class="card-body text-center">
                                <div class="icon-big text-center icon-success" style="font-size: 3rem; margin-bottom: 15px;">
                                    <i class="fas fa-sensor"></i>
                                </div>
                                <p class="card-category" style="font-size: 1.2rem; font-weight: bold;">Sensores Activos</p>
                                <h3 class="card-title" style="font-size: 3rem; font-weight: bold; color: var(--porco-normal);">{{ $totalSensors }}</h3>
                            </div>
                            <div class="card-footer text-center">
                                <div class="stats">
                                    <small class="text-muted">Total Conectados</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-stats">
                            <div class="card-body text-center">
                                <div class="icon-big text-center icon-info" style="font-size: 3rem; margin-bottom: 15px;">
                                    <i class="fas fa-chart-bar"></i>
                                </div>
                                <p class="card-category" style="font-size: 1.2rem; font-weight: bold;">Lecturas Totales</p>
                                <h3 class="card-title" id="dashboardTotalReadings" style="font-size: 3rem; font-weight: bold; color: var(--porco-info);">{{ $totalReadings }}</h3>
                            </div>
                            <div class="card-footer text-center">
                                <div class="stats">
                                    <small class="text-muted">Últimas 24h</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-stats">
                            <div class="card-body text-center">
                                <div class="icon-big text-center icon-warning" style="font-size: 3rem; margin-bottom: 15px;">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                                <p class="card-category" style="font-size: 1.2rem; font-weight: bold;">Alertas</p>
                                <h3 class="card-title" id="dashboardTotalAlerts" style="font-size: 3rem; font-weight: bold; color: var(--porco-warning);">{{ $alerts }}</h3>
                            </div>
                            <div class="card-footer text-center">
                                <div class="stats">
                                    <small class="text-muted">Activas</small>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card card-stats">
                            <div class="card-body text-center">
                                <div class="icon-big text-center icon-warning" style="font-size: 3rem; margin-bottom: 15px;">
                                    <i class="fas fa-thermometer-half"></i>
                                </div>
                                <p class="card-category" style="font-size: 1.2rem; font-weight: bold;">Temp. Promedio</p>
                                <h3 class="card-title" style="font-size: 3rem; font-weight: bold; color: var(--porco-warning);">{{ $avgTemperature === null ? '—' : number_format($avgTemperature, 1).'°C' }}</h3>
                            </div>
                            <div class="card-footer text-center">
                                <div class="stats">
                                    <small class="text-muted">Actual</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de lecturas ESP32 (sobre el panel de configuración) -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header card-header-info d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
                                <div>
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-table"></i> Últimas lecturas de sensores
                                    </h5>
                                    <small class="text-white-50" id="esp32DashboardSyncInfo">Sincronización automática cada 1s · Última sync: -</small>
                                </div>
                                <small class="text-white-50"><span id="esp32DashboardTotalBadge">{{ $esp32Lecturas->total() }}</span> registros</small>
                            </div>
                            <div class="card-body">
                                <div class="d-flex justify-content-end align-items-center mb-2" style="gap: 12px;">
                                    <small><strong>Último MQ-7:</strong> <span id="dashLastMq7">-</span></small>
                                    <small><strong>Último MQ-135:</strong> <span id="dashLastMq135">-</span></small>
                                </div>
                                @include('partials.esp32-mpu-vibration-card')
                                @include('partials.esp32-dual-charts')
                                <form method="GET" action="{{ url()->current() }}" class="row g-2 align-items-end mb-3">
                                    <div class="col-md-3">
                                        <label class="form-label small text-muted mb-1">Dispositivo</label>
                                        <select name="esp32_device" class="form-control form-control-sm">
                                            <option value="esp32_gases_01" {{ request('esp32_device', 'esp32_gases_01') === 'esp32_gases_01' ? 'selected' : '' }}>esp32_gases_01 (Gases + MPU + SW)</option>
                                            <option value="esp32_signos_01" {{ request('esp32_device') === 'esp32_signos_01' ? 'selected' : '' }}>esp32_signos_01 (Signos Vitales)</option>
                                            <option value="all" {{ request('esp32_device') === 'all' ? 'selected' : '' }}>Todos los ESP32</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small text-muted mb-1">Desde (fecha y hora)</label>
                                        <input type="datetime-local" name="fecha_desde" value="{{ request('fecha_desde') }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label small text-muted mb-1">Hasta (fecha y hora)</label>
                                        <input type="datetime-local" name="fecha_hasta" value="{{ request('fecha_hasta') }}" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-md-3 d-flex" style="gap: 8px;">
                                        <button type="submit" class="btn btn-sm btn-primary">Filtrar historial</button>
                                        <a href="{{ url()->current() }}" class="btn btn-sm btn-outline-secondary">Limpiar</a>
                                    </div>
                                </form>
                                <x-table-toolbar
                                    :paginator="$esp32Lecturas"
                                    per-page-param="esp32_per_page"
                                    page-param="esp32_page"
                                    sort-param="esp32_sort"
                                    dir-param="esp32_dir"
                                    label="lecturas ESP32"
                                />
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover table-striped">
                                        <thead class="table-info">
                                            <tr>
                                                <x-sortable-th column="created_at" label="Fecha / Hora" :current-sort="$esp32Sort['key'] ?? 'created_at'" :current-dir="$esp32Sort['dir'] ?? 'desc'" sort-param="esp32_sort" dir-param="esp32_dir" page-param="esp32_page" />
                                                <th>MQ-7 (CO)</th>
                                                <th>MQ-135 (Aire)</th>
                                                <th>MPU-6050 (Acel / Giro)</th>
                                                <th>Vibración (SW-1801P)</th>
                                                <th>Estado</th>
                                            </tr>
                                        </thead>
                                        <tbody id="esp32DashboardTableBody">
                                            @forelse($esp32Lecturas ?? [] as $lectura)
                                            @php
                                                $pl = is_array($lectura->payload) ? $lectura->payload : [];
                                                $vib = (bool) ($lectura->vibracion_detectada ?? ($pl['vibracion_detectada'] ?? false));
                                                $alGas = (bool) ($lectura->alerta_gases ?? ($pl['alerta_gases'] ?? ($pl['alerta'] ?? false)));
                                                $tipoAl = ($alGas && $vib) ? 'alerta_combinada' : ($alGas ? 'alerta_gases' : ($vib ? 'alerta_vibracion' : 'normal'));
                                                $mpuOk = $lectura->mpu6050_disponible ?? (array_key_exists('mpu6050_disponible', $pl) ? (bool) $pl['mpu6050_disponible'] : null);
                                                $axVal = $lectura->aceleracion_x_g ?? ($pl['aceleracion_x_g'] ?? null);
                                                $ayVal = $lectura->aceleracion_y_g ?? ($pl['aceleracion_y_g'] ?? null);
                                                $azVal = $lectura->aceleracion_z_g ?? ($pl['aceleracion_z_g'] ?? null);
                                                $gxVal = $lectura->giroscopio_x_dps ?? ($pl['giroscopio_x_dps'] ?? null);
                                                $gyVal = $lectura->giroscopio_y_dps ?? ($pl['giroscopio_y_dps'] ?? null);
                                                $gzVal = $lectura->giroscopio_z_dps ?? ($pl['giroscopio_z_dps'] ?? null);
                                            @endphp
                                            <tr data-esp32-id="{{ $lectura->id }}" class="{{ $tipoAl !== 'normal' ? 'table-danger' : '' }}">
                                                <td class="text-primary">{{ ($lectura->recibido_en ?? $lectura->created_at)->format('d/m H:i:s') }}</td>
                                                <td>
                                                    @if(is_array($lectura->payload))
                                                        <span class="badge {{ !isset($lectura->payload['mq7_co']) ? 'badge-secondary' : ($lectura->payload['mq7_co'] > 2200 ? 'badge-danger' : 'badge-success') }}">
                                                            {{ $lectura->payload['mq7_co'] ?? 'Sin dato' }}
                                                        </span>
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if(is_array($lectura->payload))
                                                        <span class="badge {{ !isset($lectura->payload['mq135_aire']) ? 'badge-secondary' : ($lectura->payload['mq135_aire'] > 2850 ? 'badge-danger' : 'badge-success') }}">
                                                            {{ $lectura->payload['mq135_aire'] ?? 'Sin dato' }}
                                                        </span>
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td class="small font-monospace">
                                                    @if($mpuOk === true && $axVal !== null)
                                                        <div>A(g): {{ number_format((float)$axVal, 2) }}, {{ number_format((float)$ayVal, 2) }}, {{ number_format((float)$azVal, 2) }}</div>
                                                        <div class="text-muted">G(°/s): {{ number_format((float)$gxVal, 2) }}, {{ number_format((float)$gyVal, 2) }}, {{ number_format((float)$gzVal, 2) }}</div>
                                                    @elseif($mpuOk === false)
                                                        <span class="badge badge-warning">MPU no disponible</span>
                                                    @else
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($vib)
                                                        <span class="badge badge-warning">Vibración detectada</span>
                                                    @else
                                                        <span class="badge badge-secondary">Sin vibración</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($tipoAl === 'alerta_combinada')
                                                        <span class="badge badge-danger">Alerta combinada</span>
                                                    @elseif($tipoAl === 'alerta_gases')
                                                        <span class="badge badge-warning">Alerta de gases</span>
                                                    @elseif($tipoAl === 'alerta_vibracion')
                                                        <span class="badge badge-info">Alerta de vibración</span>
                                                    @else
                                                        <span class="badge badge-success">Normal</span>
                                                    @endif
                                                </td>
                                            </tr>
                                            @empty
                                            <tr>
                                                <td colspan="6" class="text-center text-muted py-3">
                                                    <i class="fas fa-info-circle"></i> No hay lecturas aún. Conectá el ESP32 para ver datos.
                                                </td>
                                            </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                <x-table-pagination :paginator="$esp32Lecturas" label="lecturas ESP32" />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Configuración ESP32 -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        @include('partials.esp32-vital-signs-card')
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header card-header-primary d-flex align-items-center justify-content-between">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-microchip"></i> ESP32 — Configuración y Estado
                                </h5>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-success btn-sm" onclick="conectarEsp32()">
                                        <i class="fas fa-plug"></i> Conectar
                                    </button>
                                    <button class="btn btn-danger btn-sm" onclick="desconectarEsp32()">
                                        <i class="fas fa-power-off"></i> Desconectar
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-5">
                                        <label class="form-label">Dirección IP</label>
                                        <input type="text" id="esp32Ip" class="form-control" value="{{ $esp32Ip ?? config('esp32.ip', env('ESP32_IP', '192.168.1.205')) }}" placeholder="192.168.1.205">
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label">Dirección MAC</label>
                                        <input type="text" id="esp32Mac" class="form-control" value="{{ $esp32Mac ?? config('esp32.mac', '00:4B:12:35:3E:00') }}" placeholder="00:4B:12:35:3E:00" readonly>
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end">
                                        <button class="btn btn-primary w-100" onclick="saveEsp32Config()">
                                            <i class="fas fa-save"></i> Guardar
                                        </button>
                                    </div>
                                </div>
                                <hr>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div id="esp32Status" class="p-3 rounded text-center" style="background: var(--bg-2); border: 1px solid var(--border);">
                                            <h6>Estado</h6>
                                            <div id="esp32StatusText" class="text-muted">
                                                <i class="fas fa-circle-notch fa-spin"></i> Verificando...
                                            </div>
                                            <small id="esp32Latency" class="text-muted"></small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <h6>Últimas Lecturas</h6>
                                        <div id="esp32Lecturas" style="max-height: 200px; overflow-y: auto;">
                                            @forelse($esp32Lecturas ?? [] as $lectura)
                                                <div class="small border-bottom py-1">
                                                    <span class="text-primary">{{ $lectura->created_at->format('H:i:s') }}</span>
                                                    @if($lectura->tipo === 'gases_toxicos' && is_array($lectura->payload))
                                                        <span class="badge badge-secondary">MQ-7: {{ $lectura->payload['mq7_co'] ?? '?' }}</span>
                                                        <span class="badge badge-secondary">MQ-135: {{ $lectura->payload['mq135_aire'] ?? '?' }}</span>
                                                        @if($lectura->payload['alerta'] ?? false)
                                                            <span class="badge badge-danger">ALERTA</span>
                                                        @endif
                                                    @elseif(is_array($lectura->payload))
                                                        @foreach($lectura->payload as $k => $v)
                                                            <span class="badge badge-secondary me-1">{{ $k }}: {{ is_array($v) ? json_encode($v) : $v }}</span>
                                                        @endforeach
                                                    @else
                                                        <span>{{ $lectura->tipo }}: {{ json_encode($lectura->payload) }}</span>
                                                    @endif
                                                </div>
                                            @empty
                                                <div class="text-muted small">Sin lecturas aún</div>
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sensores Locales (Tabla) -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header card-header-primary d-flex align-items-center justify-content-between">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-database"></i> Sensores en Base de Datos
                                </h5>
                                <div>
                                    <a href="{{ route('sensors.devices.index') }}" class="btn btn-outline-light btn-sm">
                                        <i class="fas fa-cogs"></i> Ver Todos / Editar
                                    </a>
                                    <a href="{{ route('sensors.devices.create') }}" class="btn btn-success btn-sm">
                                        <i class="fas fa-plus"></i> Agregar
                                    </a>
                                </div>
                            </div>
                            <div class="card-body">
                                @if($localSensores->isEmpty())
                                    <div class="alert alert-info mb-0">No hay sensores registrados en la base de datos local.</div>
                                @else
                                    <x-table-toolbar
                                        :paginator="$localSensores"
                                        :sort-options="['created_at' => 'Fecha de registro', 'id' => 'ID', 'device_id' => 'Device ID', 'nombre' => 'Nombre', 'estado' => 'Estado']"
                                        :current-sort="$localSort['key'] ?? 'created_at'"
                                        :current-dir="$localSort['dir'] ?? 'desc'"
                                        default-sort="created_at"
                                        default-dir="desc"
                                        per-page-param="local_per_page"
                                        page-param="local_page"
                                        sort-param="local_sort"
                                        dir-param="local_dir"
                                        label="sensores locales"
                                    />
                                    <div class="table-responsive">
                                        <table class="table table-hover table-sm">
                                            <thead>
                                                <tr>
                                                    <x-sortable-th column="id" label="ID" :current-sort="$localSort['key'] ?? 'created_at'" :current-dir="$localSort['dir'] ?? 'desc'" sort-param="local_sort" dir-param="local_dir" page-param="local_page" />
                                                    <x-sortable-th column="device_id" label="Device ID" :current-sort="$localSort['key'] ?? 'created_at'" :current-dir="$localSort['dir'] ?? 'desc'" sort-param="local_sort" dir-param="local_dir" page-param="local_page" />
                                                    <x-sortable-th column="nombre" label="Nombre" :current-sort="$localSort['key'] ?? 'created_at'" :current-dir="$localSort['dir'] ?? 'desc'" sort-param="local_sort" dir-param="local_dir" page-param="local_page" />
                                                    <th>Área</th>
                                                    <x-sortable-th column="estado" label="Estado" :current-sort="$localSort['key'] ?? 'created_at'" :current-dir="$localSort['dir'] ?? 'desc'" sort-param="local_sort" dir-param="local_dir" page-param="local_page" />
                                                    <th>Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($localSensores as $s)
                                                <tr>
                                                    <td>{{ $s->id }}</td>
                                                    <td>{{ $s->device_id }}</td>
                                                    <td>{{ $s->nombre ?? '-' }}</td>
                                                    <td>{{ $s->area->nombre ?? 'Sin área' }}</td>
                                                    <td>
                                                        @if($s->estado === 'activo')
                                                            <span class="badge badge-success">Activo</span>
                                                        @elseif($s->estado === 'alerta')
                                                            <span class="badge badge-warning">Alerta</span>
                                                        @else
                                                            <span class="badge badge-danger">Inactivo</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <a href="{{ route('sensors.devices.edit', $s) }}" class="btn btn-sm btn-warning" title="Editar / Cambiar Área">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <x-table-pagination :paginator="$localSensores" label="sensores locales" />
                                    <div class="mt-2 text-muted small">
                                        <i class="fas fa-info-circle"></i> Total: {{ $localSensores->total() }} sensor(es)
                                        @if(($totalSensors ?? 0) > 0)
                                            | <i class="fas fa-fire"></i> Firebase activo: {{ $totalSensors }} sensor(es)
                                        @else
                                            | <i class="fas fa-cloud-off"></i> Firebase no disponible — los sensores se muestran desde BD local
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gráficos -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Temperatura por Sensor</h4>
                            </div>
                            <div class="card-body">
                                <canvas id="temperatureChart" width="400" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Humedad por Sensor</h4>
                            </div>
                            <div class="card-body">
                                <canvas id="humidityChart" width="400" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lista de Sensores Interactiva -->
                <div class="row mt-4">
                    <div class="col-lg-12">
                        <div class="card animate__animated animate__fadeInUp">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h4 class="card-title mb-0">
                                    <i class="fas fa-list"></i> Estado de Sensores
                                </h4>
                                <div class="d-flex gap-2">
                                    <button id="exportBtn" class="btn btn-outline-success btn-sm">
                                        <i class="fas fa-download"></i> Exportar
                                    </button>
                                    <button id="toggleViewBtn" class="btn btn-outline-info btn-sm">
                                        <i class="fas fa-th"></i> Vista Tarjetas
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <x-table-toolbar
                                    :paginator="$activeSensors"
                                    :sort-options="['id' => 'Sensor ID', 'tipo' => 'Tipo', 'area' => 'Área', 'ultima_lectura' => 'Última Lectura']"
                                    :current-sort="$fbSort['key'] ?? 'id'"
                                    :current-dir="$fbSort['dir'] ?? 'asc'"
                                    default-sort="id"
                                    default-dir="asc"
                                    per-page-param="fb_per_page"
                                    page-param="fb_page"
                                    sort-param="fb_sort"
                                    dir-param="fb_dir"
                                    label="sensores Firebase"
                                />
                                <!-- Vista Tabla -->
                                <div id="tableView" class="table-responsive">
                                    <table class="table table-hover table-striped" id="sensorsTable">
                                        <thead class="table-dark">
                                            <tr>
                                                <x-sortable-th column="id" label="Sensor ID" :current-sort="$fbSort['key'] ?? 'id'" :current-dir="$fbSort['dir'] ?? 'asc'" sort-param="fb_sort" dir-param="fb_dir" page-param="fb_page" />
                                                <th><i class="fas fa-circle"></i> Estado</th>
                                                <x-sortable-th column="tipo" label="Tipo" :current-sort="$fbSort['key'] ?? 'id'" :current-dir="$fbSort['dir'] ?? 'asc'" sort-param="fb_sort" dir-param="fb_dir" page-param="fb_page" />
                                                <x-sortable-th column="area" label="Área" :current-sort="$fbSort['key'] ?? 'id'" :current-dir="$fbSort['dir'] ?? 'asc'" sort-param="fb_sort" dir-param="fb_dir" page-param="fb_page" />
                                                <x-sortable-th column="ultima_lectura" label="Última Lectura" :current-sort="$fbSort['key'] ?? 'id'" :current-dir="$fbSort['dir'] ?? 'asc'" sort-param="fb_sort" dir-param="fb_dir" page-param="fb_page" />
                                                <th><i class="fas fa-tachometer-alt"></i> Valor 1</th>
                                                <th><i class="fas fa-tachometer-alt"></i> Valor 2</th>
                                                <th><i class="fas fa-exclamation-triangle"></i> Alertas</th>
                                                <th><i class="fas fa-cogs"></i> Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($activeSensors as $sensorId)
                                                <tr class="sensor-row" data-tipo="{{ $sensorData[$sensorId]['tipo'] ?? '' }}" data-estado="activo" data-area="{{ $sensorData[$sensorId]['area'] ?? '' }}">
                                                    <td>
                                                        <strong class="text-primary">{{ $sensorId }}</strong>
                                                        <div class="progress mt-1" style="height: 4px;">
                                                            <div class="progress-bar bg-success" style="width: 100%"></div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-success">Activo</span>
                                                    </td>
                                                    <td>
                                                        @if(isset($sensorData[$sensorId]['tipo']))
                                                            @switch($sensorData[$sensorId]['tipo'])
                                                                @case('movimiento_tierra')
                                                                    <span class="badge badge-warning">
                                                                        <i class="fas fa-mountain"></i> Movimiento Tierra
                                                                    </span>
                                                                    @break
                                                                @case('gases_toxicos')
                                                                    <span class="badge badge-warning">
                                                                        <i class="fas fa-skull-crossbones"></i> Gases Tóxicos
                                                                    </span>
                                                                    @break
                                                                @case('signos_vitales')
                                                                    <span class="badge badge-info">
                                                                        <i class="fas fa-heartbeat"></i> Signos Vitales
                                                                    </span>
                                                                    @break
                                                                @default
                                                                    <span class="badge badge-secondary">Desconocido</span>
                                                            @endswitch
                                                        @else
                                                            <span class="badge badge-secondary">Sin Tipo</span>
                                                        @endif
                                                    </td>
                                                    <td>{{ $sensorData[$sensorId]['area'] ?? '-' }}</td>
                                                    <td>
                                                        @if(isset($sensorData[$sensorId]['ultima_lectura']))
                                                            <span class="text-success">
                                                                <i class="fas fa-clock"></i> {{ \Carbon\Carbon::parse($sensorData[$sensorId]['ultima_lectura'])->format('d/m/Y H:i') }}
                                                            </span>
                                                        @else
                                                            <span class="text-muted">-</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if(isset($sensorData[$sensorId]['tipo']))
                                                            @switch($sensorData[$sensorId]['tipo'])
                                                                @case('movimiento_tierra')
                                                                    <span class="text-warning">{{ $sensorData[$sensorId]['movimiento'] ?? '-' }} mm</span>
                                                                    @break
                                                                @case('gases_toxicos')
                                                                    <span class="text-warning">CO: {{ $sensorData[$sensorId]['co'] ?? '-' }} ppm</span>
                                                                    @break
                                                                @case('signos_vitales')
                                                                    <span class="text-info">{{ $sensorData[$sensorId]['frecuencia_cardiaca'] ?? '-' }} bpm</span>
                                                                    @break
                                                                @default
                                                                    -
                                                            @endswitch
                                                        @else
                                                            -
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if(isset($sensorData[$sensorId]['tipo']))
                                                            @switch($sensorData[$sensorId]['tipo'])
                                                                @case('movimiento_tierra')
                                                                    <span class="text-primary">{{ $sensorData[$sensorId]['aceleracion'] ?? '-' }} g</span>
                                                                    @break
                                                                @case('gases_toxicos')
                                                                    <span class="text-success">O₂: {{ $sensorData[$sensorId]['oxigeno'] ?? '-' }}%</span>
                                                                    @break
                                                                @case('signos_vitales')
                                                                    <span class="text-secondary">{{ $sensorData[$sensorId]['saturacion_oxigeno'] ?? '-' }}%</span>
                                                                    @break
                                                                @default
                                                                    -
                                                            @endswitch
                                                        @else
                                                            -
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if(isset($sensorData[$sensorId]['alertas']) && count($sensorData[$sensorId]['alertas']) > 0)
                                                            <span class="badge badge-warning">{{ count($sensorData[$sensorId]['alertas']) }}</span>
                                                        @else
                                                            <span class="badge badge-success">0</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="btn-group" role="group">
                                                            <a href="{{ route('firebase-sensors.show', $sensorId) }}" class="btn btn-sm btn-primary" title="Ver Detalles">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                            @if(auth()->user()->hasAnyRole(['administrador-principal', 'administrador-area']))
                                                                <button class="btn btn-sm btn-warning" title="Configurar" onclick="configurarSensor('{{ $sensorId }}')">
                                                                    <i class="fas fa-cog"></i>
                                                                </button>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="10" class="text-center py-5">
                                                        <i class="fas fa-sensor fa-3x text-muted mb-3"></i>
                                                        <h5 class="text-muted">No hay sensores activos</h5>
                                                        <p class="text-muted">Los sensores aparecerán aquí cuando estén conectados.</p>
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                <x-table-pagination :paginator="$activeSensors" label="sensores Firebase" />

                                <!-- Vista Tarjetas (oculta por defecto) -->
                                <div id="cardView" class="row" style="display: none;">
                                    @forelse($activeSensors as $sensorId)
                                        <div class="col-md-4 mb-4 sensor-card" data-tipo="{{ $sensorData[$sensorId]['tipo'] ?? '' }}" data-estado="activo" data-area="{{ $sensorData[$sensorId]['area'] ?? '' }}">
                                            <div class="card h-100 border-primary">
                                                <div class="card-header bg-primary text-white">
                                                    <h6 class="card-title mb-0">
                                                        <i class="fas fa-sensor"></i> {{ $sensorId }}
                                                    </h6>
                                                </div>
                                                <div class="card-body">
                                                    <div class="mb-2">
                                                        <span class="badge badge-success">Activo</span>
                                                        @if(isset($sensorData[$sensorId]['tipo']))
                                                            @switch($sensorData[$sensorId]['tipo'])
                                                                @case('movimiento_tierra')
                                                                    <span class="badge badge-warning ml-1">Movimiento Tierra</span>
                                                                    @break
                                                                @case('gases_toxicos')
                                                                    <span class="badge badge-warning ml-1">Gases Tóxicos</span>
                                                                    @break
                                                                @case('signos_vitales')
                                                                    <span class="badge badge-info ml-1">Signos Vitales</span>
                                                                    @break
                                                            @endswitch
                                                        @endif
                                                    </div>
                                                    <p class="mb-1"><strong>Área:</strong> {{ $sensorData[$sensorId]['area'] ?? '-' }}</p>
                                                    <p class="mb-1"><strong>Última Lectura:</strong>
                                                        @if(isset($sensorData[$sensorId]['ultima_lectura']))
                                                            {{ \Carbon\Carbon::parse($sensorData[$sensorId]['ultima_lectura'])->format('d/m/Y H:i') }}
                                                        @else
                                                            -
                                                        @endif
                                                    </p>
                                                </div>
                                                <div class="card-footer">
                                                    <a href="{{ route('firebase-sensors.show', $sensorId) }}" class="btn btn-primary btn-sm">
                                                        <i class="fas fa-eye"></i> Ver Detalles
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <div class="col-12 text-center py-5">
                                            <i class="fas fa-sensor fa-3x text-muted mb-3"></i>
                                            <h5 class="text-muted">No hay sensores activos</h5>
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Datos para gráficos
    const sensorData = @json($sensorData);
    const labels = [];
    const temperatures = [];
    const humidities = [];

    Object.keys(sensorData).forEach(sensorId => {
        labels.push(sensorId);
        temperatures.push(sensorData[sensorId].temperatura ?? null);
        humidities.push(sensorData[sensorId].humedad ?? null);
    });

    window._sensorDashboardCharts = [];
    window.renderSensorDashboardCharts = function() {
        if (typeof Chart === 'undefined') return;
        if (Array.isArray(window._sensorDashboardCharts)) {
            window._sensorDashboardCharts.forEach(function(ch) {
                try { if (ch) ch.destroy(); } catch (e) {}
            });
            window._sensorDashboardCharts = [];
        }

        const isLight = (document.documentElement.getAttribute('data-theme') === 'light')
            || (document.body && document.body.classList.contains('light-edition'));
        window._lastSensorDashboardTheme = isLight ? 'light' : 'dark';
        const chartTheme = {
            text: isLight ? '#0B1220' : '#FFFFFF',
            grid: isLight ? 'rgba(11, 18, 32, 0.15)' : 'rgba(230, 237, 247, 0.20)'
        };

        const tempEl = document.getElementById('temperatureChart');
        if (tempEl) {
            const tempCtx = tempEl.getContext('2d');
            window._sensorDashboardCharts.push(new Chart(tempCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Temperatura (°C)',
                        data: temperatures,
                        backgroundColor: 'rgba(197, 45, 89, 0.7)',
                        borderColor: 'rgba(197, 45, 89, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { labels: { color: chartTheme.text, font: { weight: '600' } } }
                    },
                    scales: {
                        x: { ticks: { color: chartTheme.text, font: { weight: '600' } }, grid: { color: chartTheme.grid } },
                        y: {
                            beginAtZero: true,
                            ticks: { color: chartTheme.text, font: { weight: '600' } },
                            grid: { color: chartTheme.grid }
                        }
                    }
                }
            }));
        }

        const humEl = document.getElementById('humidityChart');
        if (humEl) {
            const humCtx = humEl.getContext('2d');
            window._sensorDashboardCharts.push(new Chart(humCtx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Humedad (%)',
                        data: humidities,
                        backgroundColor: 'rgba(59, 130, 246, 0.7)',
                        borderColor: 'rgba(59, 130, 246, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { labels: { color: chartTheme.text, font: { weight: '600' } } }
                    },
                    scales: {
                        x: { ticks: { color: chartTheme.text, font: { weight: '600' } }, grid: { color: chartTheme.grid } },
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: { color: chartTheme.text, font: { weight: '600' } },
                            grid: { color: chartTheme.grid }
                        }
                    }
                }
            }));
        }
    };
    window.renderSensorDashboardCharts();
    if (typeof MutationObserver !== 'undefined') {
        const obs = new MutationObserver(function() {
            const nowLight = (document.documentElement.getAttribute('data-theme') === 'light')
                || (document.body && document.body.classList.contains('light-edition'));
            const nextTheme = nowLight ? 'light' : 'dark';
            if (window._lastSensorDashboardTheme !== nextTheme) {
                window.renderSensorDashboardCharts();
            }
        });
        obs.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme', 'class'] });
        if (document.body) {
            obs.observe(document.body, { attributes: true, attributeFilter: ['class', 'data-bs-theme'] });
        }
    }

    // Funcionalidad de filtros
    const tipoFilter = document.getElementById('tipoFilter');
    const estadoFilter = document.getElementById('estadoFilter');
    const areaFilter = document.getElementById('areaFilter');
    const sensorRows = document.querySelectorAll('.sensor-row');
    const sensorCards = document.querySelectorAll('.sensor-card');

    function filterSensors() {
        const tipoValue = tipoFilter.value;
        const estadoValue = estadoFilter.value;
        const areaValue = areaFilter.value;

        sensorRows.forEach(row => {
            const tipo = row.dataset.tipo;
            const estado = row.dataset.estado;
            const area = row.dataset.area;

            const matchesTipo = !tipoValue || tipo === tipoValue;
            const matchesEstado = !estadoValue || estado === estadoValue;
            const matchesArea = !areaValue || area === areaValue;

            if (matchesTipo && matchesEstado && matchesArea) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });

        sensorCards.forEach(card => {
            const tipo = card.dataset.tipo;
            const estado = card.dataset.estado;
            const area = card.dataset.area;

            const matchesTipo = !tipoValue || tipo === tipoValue;
            const matchesEstado = !estadoValue || estado === estadoValue;
            const matchesArea = !areaValue || area === areaValue;

            if (matchesTipo && matchesEstado && matchesArea) {
                card.style.display = '';
            } else {
                card.style.display = 'none';
            }
        });
    }

    tipoFilter.addEventListener('change', filterSensors);
    estadoFilter.addEventListener('change', filterSensors);
    areaFilter.addEventListener('change', filterSensors);

    // Botón de actualizar (sincronización manual inmediata reutilizando el motor incremental)
    const refreshBtn = document.getElementById('refreshBtn');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function() {
            const btn = this;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sincronizando...';
            btn.disabled = true;
            Promise.resolve(window.pollEsp32Dashboard && window.pollEsp32Dashboard(true))
                .finally(() => {
                    btn.innerHTML = '<i class="fas fa-sync-alt"></i> Actualizar Datos';
                    btn.disabled = false;
                });
        });
    }

    // Alternar vista tabla/tarjetas
    const tableView = document.getElementById('tableView');
    const cardView = document.getElementById('cardView');
    const toggleViewBtn = document.getElementById('toggleViewBtn');

    toggleViewBtn.addEventListener('click', function() {
        if (tableView.style.display === 'none') {
            tableView.style.display = '';
            cardView.style.display = 'none';
            this.innerHTML = '<i class="fas fa-th"></i> Vista Tarjetas';
        } else {
            tableView.style.display = 'none';
            cardView.style.display = '';
            this.innerHTML = '<i class="fas fa-list"></i> Vista Tabla';
        }
    });

    // Botón de exportar (simulado)
    document.getElementById('exportBtn').addEventListener('click', function() {
        showInfo('Funcionalidad de exportación próximamente disponible.');
    });

    // Función para configurar sensor (placeholder)
    window.configurarSensor = function(sensorId) {
        showInfo(`Configuración para sensor ${sensorId} próximamente disponible.`);
    };

    // ESP32: polling incremental automático cada 1 segundo
    if (window.initEsp32DashboardPolling) {
        window.initEsp32DashboardPolling();
    }
});</script>

<script>
(function() {
    const LIVE_URL = '{{ route("api.sensor.esp32.live") }}';
    const POLL_MS = 1000;
    const MAX_POINTS = 20;
    const MAX_ROWS = {{ (int) request('esp32_per_page', 10) }};

    let lastId = {{ (int) ($esp32Lecturas->max('id') ?? 0) }};
    let isFetching = false;
    let timer = null;
    let points = [];
    const seenIds = new Set(
        Array.from(document.querySelectorAll('#esp32DashboardTableBody tr[data-esp32-id]'))
            .map(tr => Number(tr.getAttribute('data-esp32-id')))
            .filter(Boolean)
    );

    function esc(v) {
        return String(v ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    function canPrepend() {
        const p = new URLSearchParams(window.location.search);
        return Number(p.get('esp32_page') || 1) === 1
            && (p.get('esp32_sort') || 'created_at') === 'created_at'
            && (p.get('esp32_dir') || 'desc') === 'desc';
    }

    function drawChart() {
        if (window.updateEsp32DualCharts) {
            window.updateEsp32DualCharts(points);
        }
    }

    function pushPoints(rows) {
        if (!rows.length) return;
        [...rows].reverse().forEach(r => {
            if (!points.some(p => p.id === r.id)) {
                points.push({ id: r.id, hora: r.hora || '', fecha: r.fecha || r.hora || '', mq7_co: r.mq7_co ?? 0, mq135_aire: r.mq135_aire ?? 0 });
            }
        });
        if (points.length > MAX_POINTS) points = points.slice(points.length - MAX_POINTS);
        drawChart();
    }

    function prependRows(rows) {
        if (!rows.length || !canPrepend()) return;
        const tbody = document.getElementById('esp32DashboardTableBody');
        const side = document.getElementById('esp32Lecturas');
        const newestFirst = [...rows].sort((a, b) => b.id - a.id);

        if (tbody) {
            const empty = tbody.querySelector('td[colspan="6"]');
            if (empty) tbody.innerHTML = '';
            [...newestFirst].reverse().forEach(l => {
                if (seenIds.has(l.id)) return;
                seenIds.add(l.id);
                const mq7 = l.mq7_co ?? '?';
                const mq135 = l.mq135_aire ?? '?';
                const tipoAl = l.tipo_alerta || ((Boolean(l.alerta) || Number(mq7) > 2200 || Number(mq135) > 2850) ? 'alerta_gases' : 'normal');
                const isAlert = tipoAl !== 'normal';
                const mpuCell = (l.mpu6050_disponible === true && l.aceleracion_x_g !== null && l.aceleracion_x_g !== undefined)
                    ? '<div>A(g): ' + Number(l.aceleracion_x_g).toFixed(2) + ', ' + Number(l.aceleracion_y_g).toFixed(2) + ', ' + Number(l.aceleracion_z_g).toFixed(2) + '</div>'
                      + '<div class="text-muted">G(°/s): ' + Number(l.giroscopio_x_dps).toFixed(2) + ', ' + Number(l.giroscopio_y_dps).toFixed(2) + ', ' + Number(l.giroscopio_z_dps).toFixed(2) + '</div>'
                    : (l.mpu6050_disponible === false ? '<span class="badge badge-warning">MPU no disponible</span>' : '<span class="text-muted">-</span>');
                const vibCell = l.vibracion_detectada ? '<span class="badge badge-warning">Vibración detectada</span>' : '<span class="badge badge-secondary">Sin vibración</span>';
                const alertBadge = tipoAl === 'alerta_combinada'
                    ? '<span class="badge badge-danger">Alerta combinada</span>'
                    : (tipoAl === 'alerta_gases'
                        ? '<span class="badge badge-warning">Alerta de gases</span>'
                        : (tipoAl === 'alerta_vibracion' ? '<span class="badge badge-info">Alerta de vibración</span>' : '<span class="badge badge-success">Normal</span>'));
                const html = '<tr data-esp32-id="' + esc(l.id) + '" class="' + (isAlert ? 'table-danger' : '') + '" style="background: rgba(46,204,113,0.18);">'
                    + '<td class="text-primary">' + esc(l.hora || '-') + '</td>'
                    + '<td><span class="badge ' + (Number(mq7) > 2200 ? 'badge-danger' : 'badge-success') + '">' + esc(mq7) + '</span></td>'
                    + '<td><span class="badge ' + (Number(mq135) > 2850 ? 'badge-danger' : 'badge-success') + '">' + esc(mq135) + '</span></td>'
                    + '<td class="small font-monospace">' + mpuCell + '</td>'
                    + '<td>' + vibCell + '</td>'
                    + '<td>' + alertBadge + '</td>'
                    + '</tr>';
                tbody.insertAdjacentHTML('afterbegin', html);
            });
            while (tbody.querySelectorAll('tr').length > MAX_ROWS) tbody.removeChild(tbody.lastElementChild);
        }

        if (side) {
            if (side.textContent.includes('Sin lecturas aún')) side.innerHTML = '';
            [...newestFirst].reverse().forEach(l => {
                if (side.querySelector('[data-side-id="' + l.id + '"]')) return;
                const h = '<div data-side-id="' + esc(l.id) + '" class="small border-bottom py-1">'
                    + '<span class="text-primary">' + esc(l.hora || '-') + '</span> '
                    + '<span class="badge badge-secondary">MQ-7: ' + esc(l.mq7_co ?? '?') + '</span> '
                    + '<span class="badge badge-secondary">MQ-135: ' + esc(l.mq135_aire ?? '?') + '</span> '
                    + (l.alerta ? '<span class="badge badge-danger">ALERTA</span>' : '')
                    + '</div>';
                side.insertAdjacentHTML('afterbegin', h);
                while (side.children.length > 10) side.removeChild(side.lastElementChild);
            });
        }
    }

    window.pollEsp32Dashboard = function(force) {
        if (isFetching || (!force && document.hidden)) return Promise.resolve();
        isFetching = true;
        const params = [];
        if (lastId > 0) params.push('since_id=' + lastId);
        if (window.lastSeenVitalId > 0) params.push('since_vitals_id=' + window.lastSeenVitalId);
        const url = params.length ? (LIVE_URL + '?' + params.join('&')) : LIVE_URL;
        return fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(data => {
                const rows = Array.isArray(data.lecturas) ? data.lecturas : [];
                if (data.incremental && rows.length > 0) {
                    prependRows(rows);
                    pushPoints(rows);
                } else if (!points.length && rows.length > 0) {
                    pushPoints(rows);
                }
                if (data.indicators) {
                    if (Number(data.indicators.latest_id) > lastId) lastId = Number(data.indicators.latest_id);
                    const badgeEl = document.getElementById('esp32DashboardTotalBadge');
                    const cardReads = document.getElementById('dashboardTotalReadings');
                    const cardAlerts = document.getElementById('dashboardTotalAlerts');
                    if (badgeEl) badgeEl.textContent = data.indicators.total_lecturas;
                    if (cardReads) cardReads.textContent = data.indicators.total_lecturas;
                    if (cardAlerts) cardAlerts.textContent = data.indicators.alertas_activas;
                }
                if (data.status && data.status.sensores) {
                    const m7 = data.status.sensores.mq7_co || {};
                    const m135 = data.status.sensores.mq135_aire || {};
                    const el7 = document.getElementById('dashLastMq7');
                    const el135 = document.getElementById('dashLastMq135');
                    if (el7 && m7.value !== null && m7.value !== undefined) el7.textContent = m7.value + ' ADC';
                    if (el135 && m135.value !== null && m135.value !== undefined) el135.textContent = m135.value + ' ADC';
                }
                const syncEl = document.getElementById('esp32DashboardSyncInfo');
                if (syncEl) syncEl.textContent = 'Sincronización automática cada 1s · Última sync: ' + (data.checked_at || new Date().toLocaleTimeString());
                if (data.status) actualizarUIEsp32(data.status);
                if (data.status && data.status.mpu_sw && window.updateEsp32MpuSwCard) {
                    window.updateEsp32MpuSwCard(data.status.mpu_sw);
                }
                if (data.indicators && Number(data.indicators.alertas_activas) > 0 && window.fetchGlobalAlertsNow) {
                    window.fetchGlobalAlertsNow();
                }
                if (data.vital_signs && window.updateEsp32VitalSignsUI) {
                    window.updateEsp32VitalSignsUI(data.vital_signs);
                }
            })
            .catch(() => {})
            .finally(() => { isFetching = false; });
    };

    window.initEsp32DashboardPolling = function() {
        window.pollEsp32Dashboard(true);
        if (timer) clearInterval(timer);
        timer = setInterval(() => window.pollEsp32Dashboard(false), POLL_MS);
    };

    window.addEventListener('beforeunload', () => { if (timer) clearInterval(timer); });
})();

function verificarEstadoEsp32() {
    if (window.pollEsp32Dashboard) window.pollEsp32Dashboard(true);
}

function conectarEsp32() {
    const statusEl = document.getElementById('esp32StatusText');
    statusEl.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Conectando...';

    fetch('{{ route("api.sensor.esp32.connect") }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
    })
    .then(r => r.json())
    .then(data => {
        actualizarUIEsp32(data);
        if (data.connected) {
            showAlert(data.mensaje || 'ESP32 conectado', 'success');
        } else {
            showAlert(data.mensaje || 'ESP32 no responde', 'warning');
        }
    })
    .catch(() => showAlert('Error de red al conectar', 'danger'));
}

function desconectarEsp32() {
    fetch('{{ route("api.sensor.esp32.disconnect") }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
    })
    .then(r => r.json())
    .then(data => {
        actualizarUIEsp32({ connected: false });
        showAlert('ESP32 desconectado manualmente', 'info');
    })
    .catch(() => showAlert('Error de red', 'danger'));
}

function actualizarUIEsp32(data) {
    const statusEl = document.getElementById('esp32StatusText');
    const latencyEl = document.getElementById('esp32Latency');
    const statusDiv = document.getElementById('esp32Status');

    if (data.connected) {
        statusEl.innerHTML = '<span style="color:var(--porco-normal);font-size:1.2rem;font-weight:700;"><i class="fas fa-check-circle"></i> Conectado</span>';
        statusDiv.style.background = 'var(--porco-normal-bg)';
        if (data.ultima_conexion) {
            const d = new Date(data.ultima_conexion);
            latencyEl.textContent = 'Último dato: ' + d.toLocaleTimeString() + ' (' + data.minutos_sin_datos + ' min atrás)';
        } else {
            latencyEl.textContent = '';
        }
    } else {
        statusEl.innerHTML = '<span style="color:var(--porco-critical);font-size:1.2rem;font-weight:700;"><i class="fas fa-times-circle"></i> Desconectado</span>';
        statusDiv.style.background = 'var(--porco-critical-bg)';
        if (data.minutos_sin_datos !== null && data.minutos_sin_datos !== undefined) {
            latencyEl.textContent = 'Sin datos desde hace ' + data.minutos_sin_datos + ' min';
        } else {
            latencyEl.textContent = 'El ESP32 no responde. Verificá que esté encendido y en la misma red.';
        }
    }
}

function saveEsp32Config() {
    const ipInput = document.getElementById('esp32Ip');
    const ip = ipInput.value.trim();

    if (!ip) { showAlert('La IP es requerida', 'warning'); return; }
    if (!/^((25[0-5]|2[0-4]\d|1?\d?\d)\.){3}(25[0-5]|2[0-4]\d|1?\d?\d)$/.test(ip)) {
        showAlert('Ingresa una dirección IPv4 válida (ej: 10.1.33.111)', 'warning');
        return;
    }

    fetch('{{ route("api.sensor.esp32.config") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        body: JSON.stringify({ ip })
    })
    .then(r => r.json().then(d => ({ ok: r.ok, data: d })))
    .then(({ ok, data }) => {
        if (ok && data.success) {
            if (data.ip) ipInput.value = data.ip;
            showAlert(data.message || 'Dirección IP guardada correctamente', 'success');
        } else {
            const errMsg = (data.errors && data.errors.ip ? data.errors.ip[0] : data.message) || 'desconocido';
            showAlert('Error al guardar: ' + errMsg, 'danger');
        }
    })
    .catch(() => showAlert('Error de red al guardar configuración', 'danger'));
}
</script>
@endpush
@endsection
