@extends('layouts.app')
@section('title','Solicitudes de Herramientas')

@section('content')
<div class="card">
    <div class="card-header card-header-primary d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
        <div>
            <h4 class="card-title mb-0">Solicitudes de Herramientas</h4>
            <p class="card-category mb-0">Lista de solicitudes enviadas por trabajadores</p>
        </div>
        <div>
            <a href="{{ route('dashboard') }}" class="btn btn-outline-light btn-sm">
                <i class="fas fa-arrow-left"></i> Volver al Dashboard
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('tool_requests.index') }}" class="mb-3" role="search" aria-label="Buscar solicitudes">
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            <div class="row align-items-end" style="row-gap: 12px;">
                <div class="col-12 col-md-6 col-lg-4">
                    <label class="form-label">Buscar</label>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Herramienta, nombre, apellidos, CI o área...">
                </div>
                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label">Estado</label>
                    <select name="estado" class="form-control">
                        <option value="">Todos</option>
                        <option value="pendiente" {{ request('estado') === 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                        <option value="aprobado" {{ request('estado') === 'aprobado' ? 'selected' : '' }}>Aprobado</option>
                        <option value="rechazado" {{ request('estado') === 'rechazado' ? 'selected' : '' }}>Rechazado</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-3 col-lg-3">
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
                    <a href="{{ route('tool_requests.index') }}" class="btn btn-secondary flex-fill m-0"><i class="fas fa-times"></i> Limpiar</a>
                </div>
            </div>
        </form>

        @php
            $sortOptions = [
                'created_at' => 'Fecha de registro',
                'id' => 'ID',
                'nombre' => 'Nombre',
                'ap_paterno' => 'Apellido Paterno',
                'ap_materno' => 'Apellido Materno',
                'ci' => 'CI',
                'herramienta' => 'Herramienta',
                'cantidad' => 'Cantidad',
                'estado' => 'Estado',
            ];
        @endphp
        <x-table-toolbar
            :paginator="$solicitudes"
            :sort-options="$sortOptions"
            :current-sort="$sort['key']"
            :current-dir="$sort['dir']"
            default-sort="created_at"
            default-dir="desc"
            label="solicitudes"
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
                        <x-sortable-th column="herramienta" label="Herramienta" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <x-sortable-th column="cantidad" label="Cantidad" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <th>Área</th>
                        <th>Observación</th>
                        <x-sortable-th column="estado" label="Estado" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <x-sortable-th column="created_at" label="Fecha Registro" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <th style="min-width: 210px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($solicitudes as $s)
                    <tr>
                        <td>{{ $s->id }}</td>
                        <td>{{ $s->trabajador->nombre ?? 'N/A' }}</td>
                        <td>{{ $s->trabajador->ap_paterno ?? '-' }}</td>
                        <td>{{ $s->trabajador->ap_materno ?? '-' }}</td>
                        <td>{{ $s->trabajador->ci ?? '-' }}</td>
                        <td>{{ $s->herramienta }}</td>
                        <td>{{ $s->cantidad ?? 1 }}</td>
                        <td>{{ $s->area->nombre ?? '-' }}</td>
                        <td>{{ Str::limit($s->observacion, 80) ?: '-' }}</td>
                        <td>
                            <span class="badge badge-{{ $s->estado === 'aprobado' ? 'success' : ($s->estado === 'rechazado' ? 'danger' : 'warning') }}">
                                {{ ucfirst($s->estado) }}
                            </span>
                        </td>
                        <td>{{ $s->created_at ? $s->created_at->format('d/m/Y H:i') : '-' }}</td>
                        <td>
                            <form method="POST" action="{{ route('tool_requests.update', $s) }}" class="d-inline-flex align-items-center" style="gap:6px;">
                                @csrf @method('PUT')
                                <select name="estado" class="form-control form-control-sm" style="width:120px;">
                                    <option value="pendiente" @if($s->estado=='pendiente') selected @endif>Pendiente</option>
                                    <option value="aprobado" @if($s->estado=='aprobado') selected @endif>Aprobado</option>
                                    <option value="rechazado" @if($s->estado=='rechazado') selected @endif>Rechazado</option>
                                </select>
                                <button class="btn btn-sm btn-primary">Actualizar</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="12" class="text-center py-4">No hay solicitudes registradas</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>

            <x-table-pagination :paginator="$solicitudes" label="solicitudes" />
        </div>
    </div>
</div>
@endsection
