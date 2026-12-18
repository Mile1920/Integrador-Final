@extends('layouts.app')
@section('title', 'Reporte de Sensores')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header card-header-secondary d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                <div>
                    <h4 class="card-title mb-0">
                        <i class="fas fa-sensor"></i> Reporte de Sensores IoT
                    </h4>
                    <p class="card-category mb-0">Estado y datos de dispositivos de monitoreo</p>
                </div>
                <div>
                    <a href="{{ route('reportes.index') }}" class="btn btn-outline-light btn-sm">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
            <div class="card-body">

                <!-- Filtros -->
                <form method="GET" action="{{ route('reportes.sensores') }}" class="mb-4">
                    @if(request()->filled('per_page'))
                        <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                    @endif
                    @if(request()->filled('sort'))
                        <input type="hidden" name="sort" value="{{ request('sort') }}">
                    @endif
                    @if(request()->filled('dir'))
                        <input type="hidden" name="dir" value="{{ request('dir') }}">
                    @endif
                    <div class="row">
                        <div class="col-md-4">
                            <label for="q" class="form-label">Buscar</label>
                            <input type="text" name="q" id="q" class="form-control" placeholder="ID sensor, tipo o área..." value="{{ request('q') }}">
                        </div>
                        <div class="col-md-3">
                            <label for="tipo" class="form-label">Tipo</label>
                            <select name="tipo" id="tipo" class="form-control">
                                <option value="">Todos</option>
                                <option value="gases_toxicos" {{ request('tipo') === 'gases_toxicos' ? 'selected' : '' }}>Gases Tóxicos</option>
                                <option value="movimiento_tierra" {{ request('tipo') === 'movimiento_tierra' ? 'selected' : '' }}>Movimiento de Tierra</option>
                                <option value="signos_vitales" {{ request('tipo') === 'signos_vitales' ? 'selected' : '' }}>Signos Vitales</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="estado" class="form-label">Estado</label>
                            <select name="estado" id="estado" class="form-control">
                                <option value="">Todos</option>
                                <option value="activo" {{ request('estado') === 'activo' ? 'selected' : '' }}>Activos</option>
                                <option value="inactivo" {{ request('estado') === 'inactivo' ? 'selected' : '' }}>Inactivos</option>
                            </select>
                        </div>
                        <div class="col-md-2 d-flex align-items-end" style="gap: 6px;">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-search"></i> Filtrar
                            </button>
                            <a href="{{ route('reportes.sensores') }}" class="btn btn-secondary btn-sm">
                                <i class="fas fa-times"></i> Limpiar
                            </a>
                        </div>
                    </div>
                </form>

                <!-- Estadísticas -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <h4>{{ $stats['total'] }}</h4>
                                <small>Total Sensores</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h4>{{ $stats['activos'] }}</h4>
                                <small>Activos</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <h4>{{ $stats['alertas'] }}</h4>
                                <small>Alertas Activas</small>
                            </div>
                        </div>
                    </div>
                </div>

                @php
                    $sortOptions = [
                        'id' => 'ID Sensor',
                        'tipo' => 'Tipo',
                        'area' => 'Área',
                        'activo' => 'Estado',
                        'ultima_lectura' => 'Última Lectura',
                        'alertas_count' => 'Alertas',
                    ];
                @endphp

                <x-table-toolbar
                    :paginator="$sensores"
                    :sort-options="$sortOptions"
                    :current-sort="$sort['key']"
                    :current-dir="$sort['dir']"
                    default-sort="id"
                    default-dir="asc"
                    label="sensores"
                />

                <!-- Tabla de Sensores -->
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead class="table-dark">
                            <tr>
                                <x-sortable-th column="id" label="ID Sensor" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="tipo" label="Tipo" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="area" label="Área" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="activo" label="Estado" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="ultima_lectura" label="Última Lectura" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="alertas_count" label="Alertas" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <th>Datos Actuales</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($sensores as $sensor)
                            <tr>
                                <td>{{ $sensor['id'] }}</td>
                                <td>
                                    <span class="badge badge-info">{{ ucfirst(str_replace('_', ' ', $sensor['tipo'])) }}</span>
                                </td>
                                <td>{{ $sensor['area'] }}</td>
                                <td>
                                    <span class="badge badge-{{ $sensor['activo'] ? 'success' : 'secondary' }}">
                                        {{ $sensor['activo'] ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td>
                                    @if($sensor['ultima_lectura'])
                                        {{ \Carbon\Carbon::parse($sensor['ultima_lectura'])->format('d/m/Y H:i') }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-{{ $sensor['alertas_count'] > 0 ? 'warning' : 'success' }}">
                                        {{ $sensor['alertas_count'] }}
                                    </span>
                                </td>
                                <td>
                                    @if(count($sensor['datos']) > 0)
                                        <small>
                                            @foreach($sensor['datos'] as $key => $value)
                                                {{ ucfirst($key) }}: {{ $value }}<br>
                                            @endforeach
                                        </small>
                                    @else
                                        <small class="text-muted">Sin datos</small>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">No hay sensores configurados</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-table-pagination :paginator="$sensores" label="sensores" />

            </div>
        </div>
    </div>
</div>
@endsection
