@extends('layouts.app')
@section('title','Sensores - Dispositivos')

@section('content')
<div class="card">
    <div class="card-header card-header-primary d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
        <div>
            <h4 class="card-title mb-0">Sensores (Dispositivos)</h4>
            <p class="card-category mb-0">Gestionar dispositivos físicos y asignarlos a áreas</p>
        </div>
        <div class="d-flex align-items-center" style="gap: 8px;">
            <a href="{{ route('dashboard') }}" class="btn btn-outline-light btn-sm">
                <i class="fas fa-arrow-left"></i> Volver al Dashboard
            </a>
            <a href="{{ route('sensors.devices.create') }}" class="btn btn-success btn-sm">
                <i class="fas fa-plus"></i> Agregar Sensor
            </a>
        </div>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('sensors.devices.index') }}" class="mb-3" role="search" aria-label="Buscar sensores">
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            <div class="row align-items-end" style="row-gap: 12px;">
                <div class="col-12 col-md-6 col-lg-4">
                    <label class="form-label">Buscar</label>
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Device ID, nombre o área...">
                </div>
                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                    <label class="form-label">Estado</label>
                    <select name="estado" class="form-control">
                        <option value="">Todos</option>
                        <option value="activo" {{ request('estado') === 'activo' ? 'selected' : '' }}>Activo</option>
                        <option value="alerta" {{ request('estado') === 'alerta' ? 'selected' : '' }}>Alerta</option>
                        <option value="inactivo" {{ request('estado') === 'inactivo' ? 'selected' : '' }}>Inactivo</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-3 col-lg-3">
                    <label class="form-label">Área</label>
                    <select name="area_id" class="form-control">
                        <option value="">Todas las áreas</option>
                        @foreach($areas ?? [] as $area)
                            <option value="{{ $area->id }}" {{ (string) request('area_id') === (string) $area->id ? 'selected' : '' }}>{{ $area->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-3 d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <button type="submit" class="btn btn-primary flex-fill m-0"><i class="fas fa-search"></i> Buscar</button>
                    <a href="{{ route('sensors.devices.index') }}" class="btn btn-secondary flex-fill m-0"><i class="fas fa-times"></i> Limpiar</a>
                </div>
            </div>
        </form>

        @php
            $sortOptions = [
                'created_at' => 'Fecha de registro',
                'id' => 'ID',
                'device_id' => 'Device ID',
                'nombre' => 'Nombre',
                'separacion_m' => 'Separación (m)',
                'estado' => 'Estado',
            ];
        @endphp
        <x-table-toolbar
            :paginator="$sensores"
            :sort-options="$sortOptions"
            :current-sort="$sort['key']"
            :current-dir="$sort['dir']"
            default-sort="created_at"
            default-dir="desc"
            label="sensores"
        />

        <div class="table-responsive">
            <table class="table table-hover table-actions-last">
                <thead>
                    <tr>
                        <x-sortable-th column="id" label="ID" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <x-sortable-th column="device_id" label="Device ID" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <x-sortable-th column="nombre" label="Nombre" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <th>Área/Nivel</th>
                        <x-sortable-th column="separacion_m" label="Separación" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <x-sortable-th column="estado" label="Estado" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <x-sortable-th column="created_at" label="Creado" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sensores as $s)
                    <tr>
                        <td>{{ $s->id }}</td>
                        <td>{{ $s->device_id }}</td>
                        <td>{{ $s->nombre ?? '-' }}</td>
                        <td>
                            {{ $s->area->nombre ?? '-' }}
                            @if($s->area && $s->area->nivel)
                                <small class="text-muted d-block">{{ $s->area->nivel }}</small>
                            @endif
                        </td>
                        <td>{{ $s->separacion_m ? $s->separacion_m . ' m' : '-' }}</td>
                        <td>
                            @if($s->estado === 'activo')
                                <span class="badge badge-success">Activo</span>
                            @elseif($s->estado === 'alerta')
                                <span class="badge badge-warning">Alerta</span>
                            @else
                                <span class="badge badge-danger">Inactivo</span>
                            @endif
                        </td>
                        <td>{{ $s->created_at ? $s->created_at->format('d/m/Y H:i') : '-' }}</td>
                        <td>
                            <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                <a href="{{ route('sensors.devices.edit', $s) }}" class="btn btn-sm btn-warning" title="Editar">Editar</a>
                                <form action="{{ route('sensors.devices.destroy', $s) }}" method="POST" class="d-inline m-0">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger"
                                        data-toggle="tooltip" data-placement="top" title="Eliminar"
                                        onclick="event.preventDefault(); systemConfirm('¿Eliminar sensor?').then(confirmed => { if(confirmed) this.closest('form').submit(); }); return false;">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-4">No hay sensores registrados</td></tr>
                    @endforelse
                </tbody>
            </table>

            <x-table-pagination :paginator="$sensores" label="sensores" />
        </div>
    </div>
</div>
@endsection
