@extends('layouts.app')
@section('title', 'Reporte de Incidentes')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header card-header-warning d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                <div>
                    <h4 class="card-title mb-0">
                        <i class="fas fa-exclamation-triangle"></i> Reporte de Incidentes
                    </h4>
                    <p class="card-category mb-0">Incidentes reportados y estado de resolución</p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 8px;">
                    <a href="{{ route('reportes.incidentes.pdf', request()->query()) }}" class="btn btn-danger btn-sm" target="_blank">
                        <i class="fas fa-file-pdf"></i> Exportar PDF
                    </a>
                    <a href="{{ route('reportes.index') }}" class="btn btn-outline-light btn-sm">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
            <div class="card-body">

                <!-- Filtros -->
                <form method="GET" action="{{ route('reportes.incidentes') }}" class="mb-4">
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
                        <div class="col-md-3">
                            <label for="q" class="form-label">Buscar</label>
                            <input type="text" name="q" id="q" class="form-control" placeholder="Nombre, apellidos, CI o descripción..." value="{{ request('q') }}">
                        </div>
                        <div class="col-md-2">
                            <label for="estado" class="form-label">Estado</label>
                            <select name="estado" id="estado" class="form-control">
                                <option value="">Todos</option>
                                <option value="pendiente" {{ request('estado') === 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                                <option value="en_proceso" {{ request('estado') === 'en_proceso' ? 'selected' : '' }}>En Proceso</option>
                                <option value="completado" {{ request('estado') === 'completado' ? 'selected' : '' }}>Completado</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="gravedad" class="form-label">Gravedad</label>
                            <select name="gravedad" id="gravedad" class="form-control">
                                <option value="">Todas</option>
                                <option value="critica" {{ request('gravedad') === 'critica' ? 'selected' : '' }}>Crítica</option>
                                <option value="alta" {{ request('gravedad') === 'alta' ? 'selected' : '' }}>Alta</option>
                                <option value="media" {{ request('gravedad') === 'media' ? 'selected' : '' }}>Media</option>
                                <option value="baja" {{ request('gravedad') === 'baja' ? 'selected' : '' }}>Baja</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                            <input type="date" name="fecha_inicio" id="fecha_inicio" class="form-control" value="{{ request('fecha_inicio') }}">
                        </div>
                        <div class="col-md-3">
                            <label for="fecha_fin" class="form-label">Fecha Fin</label>
                            <input type="date" name="fecha_fin" id="fecha_fin" class="form-control" value="{{ request('fecha_fin') }}">
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-12 text-end">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-search"></i> Filtrar
                            </button>
                            <a href="{{ route('reportes.incidentes') }}" class="btn btn-secondary btn-sm">
                                <i class="fas fa-times"></i> Limpiar
                            </a>
                        </div>
                    </div>
                </form>

                <!-- Estadísticas -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <h4>{{ $stats['total'] }}</h4>
                                <small>Total Incidentes</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h4>{{ $stats['completados'] }}</h4>
                                <small>Completados</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <h4>{{ $stats['pendientes'] }}</h4>
                                <small>Pendientes</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h4>{{ $stats['en_proceso'] }}</h4>
                                <small>En Proceso</small>
                            </div>
                        </div>
                    </div>
                </div>

                @php
                    $sortOptions = [
                        'fecha' => 'Fecha de reporte',
                        'nombre' => 'Nombre',
                        'ap_paterno' => 'Apellido paterno',
                        'ap_materno' => 'Apellido materno',
                        'ci' => 'Carnet de identidad',
                        'gravedad' => 'Gravedad',
                        'estado' => 'Estado',
                        'id' => 'ID',
                    ];
                @endphp

                <x-table-toolbar
                    :paginator="$incidentes"
                    :sort-options="$sortOptions"
                    :current-sort="$sort['key']"
                    :current-dir="$sort['dir']"
                    default-sort="fecha"
                    default-dir="desc"
                    label="incidentes"
                />

                <!-- Tabla de Incidentes -->
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead class="table-dark">
                            <tr>
                                <x-sortable-th column="nombre" label="Nombre" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="ap_paterno" label="Apellido Paterno" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="ap_materno" label="Apellido Materno" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="ci" label="CI" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <th>Descripción</th>
                                <x-sortable-th column="gravedad" label="Gravedad" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="estado" label="Estado" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="fecha" label="Fecha Reporte" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <th>Fecha Cierre</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($incidentes as $incidente)
                            <tr>
                                <td>{{ $incidente->trabajador->nombre ?? 'Sistema' }}</td>
                                <td>{{ $incidente->trabajador->ap_paterno ?? '-' }}</td>
                                <td>{{ $incidente->trabajador->ap_materno ?? '-' }}</td>
                                <td>{{ $incidente->trabajador->ci ?? '-' }}</td>
                                <td>{{ Str::limit($incidente->descripcion, 50) }}</td>
                                <td>
                                    <span class="badge badge-{{ $incidente->gravedad === 'critica' ? 'danger' : ($incidente->gravedad === 'alta' ? 'warning' : ($incidente->gravedad === 'media' ? 'info' : 'secondary')) }}">
                                        {{ ucfirst($incidente->gravedad) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-{{ $incidente->estado === 'completado' ? 'success' : ($incidente->estado === 'en_proceso' ? 'warning' : 'danger') }}">
                                        {{ $incidente->estado === 'pendiente' ? 'Aún no atendido' : ($incidente->estado === 'en_proceso' ? 'En proceso' : 'Completado') }}
                                    </span>
                                </td>
                                <td>{{ $incidente->fecha_reporte ? $incidente->fecha_reporte->format('d/m/Y H:i') : ($incidente->created_at ? $incidente->created_at->format('d/m/Y H:i') : '-') }}</td>
                                <td>{{ $incidente->cerrado_en ? $incidente->cerrado_en->format('d/m/Y H:i') : '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center text-muted">No hay incidentes registrados</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-table-pagination :paginator="$incidentes" label="incidentes" />

            </div>
        </div>
    </div>
</div>
@endsection
