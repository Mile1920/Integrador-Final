@extends('layouts.app')
@section('title','Incidentes')

@section('content')
<div class="card">
    <div class="card-header card-header-primary d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
        <div>
            <h4 class="card-title mb-0">Incidentes</h4>
            <p class="card-category mb-0">Lista de incidentes reportados</p>
        </div>
        <div>
            <a href="{{ route('dashboard') }}" class="btn btn-outline-light btn-sm">
                <i class="fas fa-arrow-left"></i> Volver al Dashboard
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('incidentes.index') }}" class="mb-3" role="search" aria-label="Buscar incidentes">
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            <div class="row align-items-end" style="row-gap: 12px;">
                <div class="col-12 col-md-6 col-lg-3">
                    <label class="form-label">Buscar</label>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Descripción, nombre, apellidos, CI o área...">
                </div>
                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label">Estado</label>
                    <select name="estado" class="form-control">
                        <option value="">Todos</option>
                        <option value="pendiente" {{ request('estado') === 'pendiente' ? 'selected' : '' }}>Aún no atendido</option>
                        <option value="en_proceso" {{ request('estado') === 'en_proceso' ? 'selected' : '' }}>En proceso</option>
                        <option value="completado" {{ request('estado') === 'completado' ? 'selected' : '' }}>Completado</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label">Gravedad</label>
                    <select name="gravedad" class="form-control">
                        <option value="">Todas</option>
                        <option value="baja" {{ request('gravedad') === 'baja' ? 'selected' : '' }}>Baja</option>
                        <option value="media" {{ request('gravedad') === 'media' ? 'selected' : '' }}>Media</option>
                        <option value="alta" {{ request('gravedad') === 'alta' ? 'selected' : '' }}>Alta</option>
                        <option value="critica" {{ request('gravedad') === 'critica' ? 'selected' : '' }}>Crítica</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label">Área</label>
                    <select name="area_id" class="form-control">
                        <option value="">Todas</option>
                        @foreach($areas ?? [] as $a)
                            <option value="{{ $a->id }}" {{ (string) request('area_id') === (string) $a->id ? 'selected' : '' }}>{{ $a->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-3 d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <button type="submit" class="btn btn-primary flex-fill m-0"><i class="fas fa-search"></i> Buscar</button>
                    <a href="{{ route('incidentes.index') }}" class="btn btn-secondary flex-fill m-0"><i class="fas fa-times"></i> Limpiar</a>
                </div>
            </div>
        </form>

        @php
            $sortOptions = [
                'fecha_reporte' => 'Fecha de reporte',
                'created_at' => 'Fecha de registro',
                'id' => 'ID',
                'nombre' => 'Nombre',
                'ap_paterno' => 'Apellido Paterno',
                'ap_materno' => 'Apellido Materno',
                'ci' => 'CI',
                'gravedad' => 'Gravedad',
                'estado' => 'Estado',
            ];
        @endphp
        <x-table-toolbar
            :paginator="$incidentes"
            :sort-options="$sortOptions"
            :current-sort="$sort['key']"
            :current-dir="$sort['dir']"
            default-sort="fecha_reporte"
            default-dir="desc"
            label="incidentes"
        />

        <div class="table-responsive">
            <table class="table table-hover table-actions-last">
                <thead>
                    <tr>
                        <x-sortable-th column="id" label="ID" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <x-sortable-th column="nombre" label="Nombre" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <x-sortable-th column="ap_paterno" label="Apellido Paterno" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <x-sortable-th column="ap_materno" label="Apellido Materno" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <x-sortable-th column="ci" label="CI" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <th>Descripción</th>
                        <x-sortable-th column="gravedad" label="Gravedad" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <x-sortable-th column="estado" label="Estado" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <th>Área</th>
                        <th>Atención</th>
                        <x-sortable-th column="fecha_reporte" label="Fecha Reporte" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <th style="min-width: 220px;">Cambiar Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($incidentes as $i)
                    <tr>
                        <td>{{ $i->id }}</td>
                        <td>{{ $i->trabajador->nombre ?? 'Sistema' }}</td>
                        <td>{{ $i->trabajador->ap_paterno ?? '-' }}</td>
                        <td>{{ $i->trabajador->ap_materno ?? '-' }}</td>
                        <td>{{ $i->trabajador->ci ?? '-' }}</td>
                        <td class="inc-desc">{{ Str::limit($i->descripcion, 100) }}</td>
                        <td>
                            <span class="badge badge-{{ $i->gravedad === 'critica' ? 'danger' : ($i->gravedad === 'alta' ? 'warning' : ($i->gravedad === 'media' ? 'info' : 'secondary')) }}">
                                {{ strtoupper($i->gravedad) }}
                            </span>
                        </td>
                        <td>{{ strtoupper(str_replace('_', ' ', $i->estado)) }}</td>
                        <td>{{ $i->area->nombre ?? '-' }}</td>
                        <td>
                            @if($i->estado === 'completado')
                                <span class="text-success font-weight-bold">Completado</span>
                            @elseif($i->estado === 'en_proceso')
                                <span class="text-warning font-weight-bold">En Proceso</span>
                            @else
                                <span class="text-danger font-weight-bold">Aún no atendido</span>
                            @endif
                        </td>
                        <td>{{ $i->fecha_reporte ? $i->fecha_reporte->format('d/m/Y H:i') : ($i->created_at ? $i->created_at->format('d/m/Y H:i') : '-') }}</td>
                        <td>
                            <form action="{{ route('incidentes.updateEstado', $i) }}" method="POST" class="d-inline">
                                @csrf
                                <div class="input-group input-group-sm">
                                    <select name="estado" class="form-control form-control-sm">
                                        <option value="pendiente" {{ $i->estado === 'pendiente' ? 'selected' : '' }}>Aún no atendido</option>
                                        <option value="en_proceso" {{ $i->estado === 'en_proceso' ? 'selected' : '' }}>En proceso</option>
                                        <option value="completado" {{ $i->estado === 'completado' ? 'selected' : '' }}>Completado</option>
                                    </select>
                                    <div class="input-group-append">
                                        <button type="submit" class="btn btn-primary btn-sm" title="Guardar estado">
                                            <i class="fas fa-save"></i>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="12" class="text-center py-4">No hay incidentes registrados</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>

            <x-table-pagination :paginator="$incidentes" label="incidentes" />
        </div>
    </div>
</div>
@endsection
