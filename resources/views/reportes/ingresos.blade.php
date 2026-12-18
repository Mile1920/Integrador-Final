@extends('layouts.app')
@section('title', 'Reporte de Ingresos')
@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header card-header-info d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
                <div>
                    <h4 class="card-title mb-0">
                        <i class="fas fa-clock"></i> Reporte de Ingresos y Salidas
                    </h4>
                    <p class="card-category mb-0">Control de acceso del personal</p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 8px;">
                    <a href="{{ route('reportes.ingresos.pdf', request()->query()) }}" class="btn btn-danger btn-sm" target="_blank">
                        <i class="fas fa-file-pdf"></i> Exportar PDF
                    </a>
                    <a href="{{ route('reportes.index') }}" class="btn btn-outline-light btn-sm">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
            <div class="card-body">

                <!-- Filtros -->
                <form method="GET" action="{{ route('reportes.ingresos') }}" class="mb-4">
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
                            <input type="text" name="q" id="q" class="form-control" placeholder="Nombre, apellidos, CI, área..." value="{{ request('q') }}">
                        </div>
                        <div class="col-md-2">
                            <label for="fecha_inicio" class="form-label">Fecha Inicio</label>
                            <input type="date" name="fecha_inicio" id="fecha_inicio" class="form-control" value="{{ $fechaInicio }}">
                        </div>
                        <div class="col-md-2">
                            <label for="fecha_fin" class="form-label">Fecha Fin</label>
                            <input type="date" name="fecha_fin" id="fecha_fin" class="form-control" value="{{ $fechaFin }}">
                        </div>
                        <div class="col-md-2">
                            <label for="area_id" class="form-label">Área</label>
                            <select name="area_id" id="area_id" class="form-control">
                                <option value="">Todas</option>
                                @foreach($areas as $area)
                                    <option value="{{ $area->id }}" {{ (string) request('area_id') === (string) $area->id ? 'selected' : '' }}>{{ $area->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="trabajador_id" class="form-label">Trabajador</label>
                            <select name="trabajador_id" id="trabajador_id" class="form-control">
                                <option value="">Todos</option>
                                @foreach($trabajadores as $trabajador)
                                    <option value="{{ $trabajador->id }}" {{ (string) request('trabajador_id') === (string) $trabajador->id ? 'selected' : '' }}>{{ $trabajador->nombre_completo }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-12 text-end">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-search"></i> Filtrar
                            </button>
                            <a href="{{ route('reportes.ingresos') }}" class="btn btn-secondary btn-sm">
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
                                <h4>{{ $stats['total_registros'] }}</h4>
                                <small>Total Registros</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h4>{{ $stats['ingresos'] }}</h4>
                                <small>Ingresos</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <h4>{{ $stats['salidas'] }}</h4>
                                <small>Salidas</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h4>{{ $stats['trabajadores_unicos'] }}</h4>
                                <small>Trabajadores Únicos</small>
                            </div>
                        </div>
                    </div>
                </div>

                @php
                    $sortOptions = [
                        'fecha' => 'Fecha/Hora',
                        'nombre' => 'Nombre',
                        'ap_paterno' => 'Apellido paterno',
                        'ap_materno' => 'Apellido materno',
                        'ci' => 'Carnet de identidad',
                        'area' => 'Área',
                        'tipo' => 'Tipo',
                        'id' => 'ID',
                    ];
                @endphp

                <x-table-toolbar
                    :paginator="$ingresos"
                    :sort-options="$sortOptions"
                    :current-sort="$sort['key']"
                    :current-dir="$sort['dir']"
                    default-sort="fecha"
                    default-dir="desc"
                    label="registros"
                />

                <!-- Tabla de Ingresos -->
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead class="table-dark">
                            <tr>
                                <x-sortable-th column="nombre" label="Nombre" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="ap_paterno" label="Apellido Paterno" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="ap_materno" label="Apellido Materno" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="ci" label="CI" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="area" label="Área" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="tipo" label="Tipo" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="fecha" label="Fecha/Hora" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <th>Subnivel</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($ingresos as $ingreso)
                            <tr>
                                <td>{{ $ingreso->trabajador->nombre ?? 'N/A' }}</td>
                                <td>{{ $ingreso->trabajador->ap_paterno ?? '-' }}</td>
                                <td>{{ $ingreso->trabajador->ap_materno ?? '-' }}</td>
                                <td>{{ $ingreso->trabajador->ci ?? '-' }}</td>
                                <td>{{ $ingreso->area->nombre ?? $ingreso->area_id }}</td>
                                <td>
                                    <span class="badge badge-{{ $ingreso->tipo === 'ingreso' ? 'success' : 'warning' }}">
                                        {{ ucfirst($ingreso->tipo) }}
                                    </span>
                                </td>
                                <td>{{ \Carbon\Carbon::parse($ingreso->registrado_en)->format('d/m/Y H:i') }}</td>
                                <td>{{ $ingreso->subnivel ?: ($ingreso->observacion ?? '-') }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted">No hay registros de ingresos en el período seleccionado</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-table-pagination :paginator="$ingresos" label="registros" />

            </div>
        </div>
    </div>
</div>
@endsection
