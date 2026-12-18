@extends('layouts.app')
@section('title', 'Centro de Alertas')

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header card-header-primary d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
                <div>
                    <h3 class="card-title mb-0">
                        <i class="fas fa-exclamation-triangle"></i> Centro de Alertas
                    </h3>
                    <small class="text-muted">Monitoreo centralizado de todas las alertas del sistema</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-light btn-sm">
                        <i class="fas fa-arrow-left"></i> Volver al Dashboard
                    </a>
                    <span class="badge badge-info">{{ $resumen['total'] ?? $alerts->total() }} alertas activas</span>
                </div>
            </div>
            <div class="card-body">

                @if(($resumen['total'] ?? 0) > 0 || $alerts->total() > 0 || request()->hasAny(['q', 'nivel', 'tipo', 'area']))
                    <div class="alert alert-info mb-4">
                        <i class="fas fa-info-circle"></i>
                        <strong>Sistema de Alertas Activo:</strong> Se muestran las últimas alertas detectadas por los sensores IoT y controles de permanencia.
                        Las alertas críticas requieren atención inmediata.
                    </div>

                    <!-- Filtros en backend -->
                    <form method="GET" action="{{ route('alerts.index') }}" class="card mb-4">
                        <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
                        <div class="card-body">
                            <div class="row align-items-end" style="row-gap: 12px;">
                                <div class="col-12 col-md-6 col-lg-3">
                                    <label class="form-label">Buscar</label>
                                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Origen, área o mensaje...">
                                </div>
                                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                                    <label class="form-label">Nivel</label>
                                    <select name="nivel" class="form-control">
                                        <option value="">Todos los niveles</option>
                                        <option value="critico" {{ request('nivel') === 'critico' ? 'selected' : '' }}>Críticas</option>
                                        <option value="alto" {{ request('nivel') === 'alto' ? 'selected' : '' }}>Altas</option>
                                        <option value="medio" {{ request('nivel') === 'medio' ? 'selected' : '' }}>Medias</option>
                                        <option value="bajo" {{ request('nivel') === 'bajo' ? 'selected' : '' }}>Bajas</option>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                                    <label class="form-label">Tipo</label>
                                    <select name="tipo" class="form-control">
                                        <option value="">Todos los tipos</option>
                                        <option value="movimiento_tierra" {{ request('tipo') === 'movimiento_tierra' ? 'selected' : '' }}>Movimiento Tierra</option>
                                        <option value="gases_toxicos" {{ request('tipo') === 'gases_toxicos' ? 'selected' : '' }}>Gases Tóxicos</option>
                                        <option value="signos_vitales" {{ request('tipo') === 'signos_vitales' ? 'selected' : '' }}>Signos Vitales</option>
                                        <option value="salida_pendiente" {{ request('tipo') === 'salida_pendiente' ? 'selected' : '' }}>Salida Pendiente</option>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                                    <label class="form-label">Área</label>
                                    <select name="area" class="form-control">
                                        <option value="">Todas las áreas</option>
                                        @foreach($areasDisponibles ?? [] as $area)
                                            <option value="{{ $area }}" {{ request('area') === $area ? 'selected' : '' }}>{{ $area }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-lg-3 d-flex align-items-center flex-wrap" style="gap: 8px;">
                                    <button type="submit" class="btn btn-primary flex-fill m-0"><i class="fas fa-search"></i> Filtrar</button>
                                    <a href="{{ route('alerts.index') }}" class="btn btn-secondary flex-fill m-0"><i class="fas fa-times"></i> Limpiar</a>
                                </div>
                            </div>
                        </div>
                    </form>

                    @php
                        $sortOptions = [
                            'timestamp' => 'Fecha/Hora',
                            'nivel' => 'Nivel',
                            'tipo' => 'Tipo',
                            'area' => 'Área',
                            'sensor' => 'Sensor / Origen',
                        ];
                    @endphp
                    <x-table-toolbar
                        :paginator="$alerts"
                        :sort-options="$sortOptions"
                        :current-sort="$sort['key']"
                        :current-dir="$sort['dir']"
                        default-sort="timestamp"
                        default-dir="desc"
                        label="alertas"
                    />

                    <!-- Tabla de Alertas -->
                    <div class="table-responsive">
                        <table class="table table-hover table-striped" id="alertsTable">
                            <thead class="table-dark">
                                <tr>
                                    <x-sortable-th column="sensor" label="Sensor / Origen" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                    <x-sortable-th column="area" label="Área" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                    <x-sortable-th column="tipo" label="Tipo" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                    <th>Mensaje</th>
                                    <x-sortable-th column="nivel" label="Nivel" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                    <x-sortable-th column="timestamp" label="Fecha/Hora" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($alerts as $alert)
                                <tr>
                                    <td><strong>{{ $alert['sensor'] }}</strong></td>
                                    <td>{{ $alert['area'] }}</td>
                                    <td>
                                        @switch($alert['tipo'])
                                            @case('movimiento_tierra')
                                                <span class="badge badge-warning"><i class="fas fa-mountain"></i> Mov. Tierra</span>
                                                @break
                                            @case('gases_toxicos')
                                                <span class="badge badge-danger"><i class="fas fa-skull-crossbones"></i> Gases Tóxicos</span>
                                                @break
                                            @case('signos_vitales')
                                                <span class="badge badge-info"><i class="fas fa-heartbeat"></i> Signos Vitales</span>
                                                @break
                                            @case('salida_pendiente')
                                                <span class="badge badge-secondary"><i class="fas fa-clock"></i> Salida Pendiente</span>
                                                @break
                                            @default
                                                <span class="badge badge-secondary">{{ $alert['tipo'] }}</span>
                                        @endswitch
                                    </td>
                                    <td>{{ $alert['mensaje'] }}</td>
                                    <td>
                                        @switch($alert['nivel'])
                                            @case('critico')
                                                <span class="badge badge-danger"><i class="fas fa-exclamation-triangle"></i> CRÍTICA</span>
                                                @break
                                            @case('alto')
                                                <span class="badge badge-warning"><i class="fas fa-exclamation-circle"></i> ALTA</span>
                                                @break
                                            @case('medio')
                                                <span class="badge badge-info"><i class="fas fa-info-circle"></i> MEDIA</span>
                                                @break
                                            @default
                                                <span class="badge badge-secondary"><i class="fas fa-check-circle"></i> BAJA</span>
                                        @endswitch
                                    </td>
                                    <td>{{ \Carbon\Carbon::parse($alert['timestamp'])->setTimezone(config('app.timezone'))->format('d/m/Y H:i:s') }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-4">No se encontraron alertas con los criterios seleccionados</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>

                        <x-table-pagination :paginator="$alerts" label="alertas" />
                    </div>

                    <!-- Estadísticas de Alertas -->
                    <div class="row mt-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0"><i class="fas fa-chart-bar"></i> Resumen de Alertas</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row text-center">
                                        <div class="col-md-3">
                                            <div class="p-3 bg-light rounded">
                                                <h4 class="text-warning mb-1">{{ $resumen['critico'] ?? 0 }}</h4>
                                                <small class="text-muted">Críticas</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="p-3 bg-light rounded">
                                                <h4 class="text-warning mb-1">{{ $resumen['alto'] ?? 0 }}</h4>
                                                <small class="text-muted">Altas</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="p-3 bg-light rounded">
                                                <h4 class="text-info mb-1">{{ $resumen['medio'] ?? 0 }}</h4>
                                                <small class="text-muted">Medias</small>
                                            </div>
                                        </div>
                                        <div class="col-md-3">
                                            <div class="p-3 bg-light rounded">
                                                <h4 class="text-secondary mb-1">{{ $resumen['bajo'] ?? 0 }}</h4>
                                                <small class="text-muted">Bajas</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                @else
                    <div class="text-center py-5">
                        <i class="fas fa-check-circle fa-4x text-success mb-4"></i>
                        <h4 class="text-success mb-3">¡Todo en Orden!</h4>
                        <p class="text-muted mb-4">
                            No hay alertas activas en el sistema. Todos los sensores están funcionando correctamente.
                        </p>
                        <div class="row justify-content-center">
                            <div class="col-md-6">
                                <div class="alert alert-success">
                                    <i class="fas fa-shield-alt"></i>
                                    <strong>Estado Seguro:</strong> El sistema de monitoreo está activo y no detecta condiciones de riesgo.
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
