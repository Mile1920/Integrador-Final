@extends('layouts.app')
@section('title', 'Reporte de Trabajadores')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header card-header-success d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                <div>
                    <h4 class="card-title mb-0">
                        <i class="fas fa-users"></i> Reporte de Trabajadores
                    </h4>
                    <p class="card-category mb-0">Listado completo del personal</p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 8px;">
                    <a href="{{ route('reportes.trabajadores.pdf', request()->query()) }}" class="btn btn-danger btn-sm" target="_blank">
                        <i class="fas fa-file-pdf"></i> Exportar PDF
                    </a>
                    <a href="{{ route('reportes.index') }}" class="btn btn-outline-light btn-sm">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
            <div class="card-body">

                <!-- Filtros -->
                <form method="GET" action="{{ route('reportes.trabajadores') }}" class="mb-4">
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
                            <input type="text" name="q" id="q" class="form-control" placeholder="Nombre, apellidos, CI, ficha o PIN..." value="{{ request('q') }}">
                        </div>
                        <div class="col-md-4">
                            <label for="area_id" class="form-label">Área</label>
                            <select name="area_id" id="area_id" class="form-control">
                                <option value="">Todas</option>
                                @foreach($areas as $area)
                                    <option value="{{ $area->id }}" {{ (string) request('area_id') === (string) $area->id ? 'selected' : '' }}>{{ $area->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="estado" class="form-label">Estado</label>
                            <select name="estado" id="estado" class="form-control">
                                <option value="">Todos</option>
                                <option value="activo" {{ request('estado') === 'activo' ? 'selected' : '' }}>Activos</option>
                                <option value="inactivo" {{ request('estado') === 'inactivo' ? 'selected' : '' }}>Inactivos</option>
                            </select>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-12 text-end">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-search"></i> Filtrar
                            </button>
                            <a href="{{ route('reportes.trabajadores') }}" class="btn btn-secondary btn-sm">
                                <i class="fas fa-times"></i> Limpiar
                            </a>
                        </div>
                    </div>
                </form>

                <!-- Estadísticas -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h4>{{ $stats['total'] }}</h4>
                                <small>Total Registrados</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h4>{{ $stats['activos'] }}</h4>
                                <small>Activos</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-secondary text-white">
                            <div class="card-body text-center">
                                <h4>{{ $stats['inactivos'] }}</h4>
                                <small>Inactivos</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <h4>{{ $stats['con_usuario'] }}</h4>
                                <small>Con Acceso</small>
                            </div>
                        </div>
                    </div>
                </div>

                @php
                    $sortOptions = [
                        'ap_paterno' => 'Apellido paterno',
                        'ap_materno' => 'Apellido materno',
                        'nombre' => 'Nombre',
                        'ci' => 'Carnet de identidad',
                        'fecha' => 'Fecha de registro',
                        'area' => 'Área',
                        'cargo' => 'Cargo',
                        'estado' => 'Estado',
                        'id' => 'ID',
                    ];
                @endphp

                <x-table-toolbar
                    :paginator="$trabajadores"
                    :sort-options="$sortOptions"
                    :current-sort="$sort['key']"
                    :current-dir="$sort['dir']"
                    default-sort="ap_paterno"
                    default-dir="asc"
                    label="trabajadores"
                />

                <!-- Tabla de Trabajadores -->
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead class="table-dark">
                            <tr>
                                <x-sortable-th column="id" label="ID" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="nombre" label="Nombre" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="ap_paterno" label="Apellido Paterno" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="ap_materno" label="Apellido Materno" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="ci" label="CI" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="cargo" label="Cargo" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="area" label="Área" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="estado" label="Estado" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <th>Acceso Sistema</th>
                                <x-sortable-th column="fecha" label="Fecha Registro" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($trabajadores as $trabajador)
                            <tr>
                                <td>{{ $trabajador->id }}</td>
                                <td>{{ $trabajador->nombre ?? '-' }}</td>
                                <td>{{ $trabajador->ap_paterno ?: '-' }}</td>
                                <td>{{ $trabajador->ap_materno ?: '-' }}</td>
                                <td>{{ $trabajador->ci ?: '-' }}</td>
                                <td>{{ $trabajador->cargo->nombre ?? '-' }}</td>
                                <td>{{ $trabajador->area->nombre ?? '-' }}</td>
                                <td>
                                    <span class="badge badge-{{ $trabajador->activo ? 'success' : 'secondary' }}">
                                        {{ $trabajador->activo ? 'Activo' : 'Inactivo' }}
                                    </span>
                                </td>
                                <td>
                                    @if($trabajador->user)
                                        <span class="badge badge-success">Sí</span>
                                    @else
                                        <span class="badge badge-secondary">No</span>
                                    @endif
                                </td>
                                <td>{{ $trabajador->created_at ? $trabajador->created_at->format('d/m/Y') : '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="10" class="text-center text-muted">No hay trabajadores registrados</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-table-pagination :paginator="$trabajadores" label="trabajadores" />

            </div>
        </div>
    </div>
</div>
@endsection
