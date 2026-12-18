@extends('layouts.app')
@section('title', 'Gestión de Áreas')

@section('content')
<div class="card">
    <div class="card-header card-header-primary d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
        <div>
            <h4 class="card-title mb-0">Áreas Registradas</h4>
            <p class="card-category mb-0">Administración de áreas de la mina</p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('dashboard') }}" class="btn btn-outline-light btn-sm">
                <i class="fas fa-arrow-left"></i> Volver al Dashboard
            </a>
            @hasrole('administrador-principal')
                <a href="{{ route('areas.create') }}" class="btn btn-success btn-sm"
                   data-toggle="tooltip" data-placement="top" title="Crear una nueva área en el sistema">
                    <i class="fas fa-plus"></i> Nueva Área
                </a>
            @endhasrole
        </div>
    </div>
    <div class="card-body">
        <!-- Barra de búsqueda y filtración -->
        <form method="GET" action="{{ route('areas.index') }}" class="mb-3" role="search" aria-label="Buscar y filtrar áreas">
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            <div class="row align-items-center" style="row-gap: 12px;">
                <div class="col-12 col-md-6 col-lg-3">
                    <input list="area-names" type="text" name="q" value="{{ request('q') }}" class="form-control w-100" placeholder="Buscar por nombre del área o nivel..." aria-label="Buscar por nombre o nivel" autocomplete="off">
                    <datalist id="area-names">
                        @isset($suggestions)
                            @foreach($suggestions as $s)
                                <option value="{{ $s }}">
                            @endforeach
                        @endisset
                    </datalist>
                </div>
                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                    <select name="nivel" class="form-control w-100" title="Filtrar por nivel" aria-label="Filtrar por nivel">
                        <option value="">-- Todos los Niveles --</option>
                        @isset($niveles)
                            @foreach($niveles as $niv)
                                <option value="{{ $niv }}" @if(request('nivel') == $niv) selected @endif>Nivel: {{ $niv }}</option>
                            @endforeach
                        @endisset
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                    <select name="estado" class="form-control w-100" title="Filtrar por estado" aria-label="Filtrar por estado">
                        <option value="">-- Todos los Estados --</option>
                        <option value="activo" @if(request('estado') === 'activo') selected @endif>Activos</option>
                        <option value="inactivo" @if(request('estado') === 'inactivo') selected @endif>Inactivos</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                    <select name="orden" class="form-control w-100" title="Ordenar resultados" aria-label="Ordenar resultados">
                        <option value="nombre_asc" @if(request('orden', 'nombre_asc') === 'nombre_asc') selected @endif>Nombre (A-Z)</option>
                        <option value="nombre_desc" @if(request('orden') === 'nombre_desc') selected @endif>Nombre (Z-A)</option>
                        <option value="recientes" @if(request('orden') === 'recientes') selected @endif>Más recientes</option>
                        <option value="antiguos" @if(request('orden') === 'antiguos') selected @endif>Más antiguos</option>
                        <option value="nivel" @if(request('orden') === 'nivel') selected @endif>Nivel</option>
                        <option value="estado" @if(request('orden') === 'estado') selected @endif>Estado</option>
                    </select>
                </div>
                <div class="col-12 col-lg-3 d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <button class="btn btn-primary flex-fill m-0" type="submit" data-toggle="tooltip" data-placement="top" title="Buscar áreas">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                    <a href="{{ route('areas.index') }}" class="btn btn-secondary flex-fill m-0" data-toggle="tooltip" data-placement="top" title="Limpiar filtros y mostrar todas">
                        <i class="fas fa-times"></i> Limpiar
                    </a>
                </div>
            </div>
        </form>

        @php
            $ordenActual = $currentOrden ?? request('orden', 'nombre_asc');
            $resetOrdenUrl = route('areas.index', \Illuminate\Support\Arr::except(request()->query(), ['orden', 'page']));
        @endphp
        <x-table-toolbar :paginator="$areas" label="áreas" />
        @if($ordenActual !== 'nombre_asc')
            <div class="mb-2">
                <a href="{{ $resetOrdenUrl }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-undo"></i> Restablecer orden predeterminado
                </a>
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover align-middle table-actions-last">
                <thead class="text-primary">
                    <tr>
                        <x-sortable-th asc-key="id_asc" desc-key="id_desc" sort-param="orden" label="ID" :current-sort="$ordenActual" />
                        <x-sortable-th asc-key="nombre_asc" desc-key="nombre_desc" sort-param="orden" label="Nombre" :current-sort="$ordenActual" />
                        <x-sortable-th asc-key="nivel_asc" desc-key="nivel_desc" sort-param="orden" label="Nivel" :current-sort="$ordenActual" />
                        <x-sortable-th asc-key="fecha_asc" desc-key="fecha_desc" sort-param="orden" label="Fecha Registro" :current-sort="$ordenActual" />
                        <x-sortable-th asc-key="estado_asc" desc-key="estado_desc" sort-param="orden" label="Estado" :current-sort="$ordenActual" />
                        <th style="min-width: 130px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($areas as $area)
                    <tr>
                        <td>{{ $area->id }}</td>
                        <td><strong>{{ $area->nombre }}</strong></td>
                        <td>{{ $area->nivel ?? '-' }}</td>
                        <td>{{ $area->created_at ? $area->created_at->format('d/m/Y') : '-' }}</td>
                        <td>
                            <span class="badge badge-{{ $area->activo ? 'success' : 'danger' }}">
                                {{ $area->activo ? 'ACTIVO' : 'INACTIVO' }}
                            </span>
                        </td>
                        <td>
                            <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                <a href="{{ route('areas.edit', $area) }}" class="btn btn-warning btn-sm"
                                   data-toggle="tooltip" data-placement="top" title="Editar área" aria-label="Editar {{ $area->nombre }}" @if(!$area->activo) disabled @endif>
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('areas.destroy', $area) }}" method="POST" class="d-inline m-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-{{ $area->activo ? 'danger' : 'success' }} btn-sm"
                                        data-toggle="tooltip" data-placement="top" title="{{ $area->activo ? 'Desactivar área' : 'Reactivar área' }}"
                                        aria-label="{{ $area->activo ? 'Desactivar' : 'Reactivar' }} {{ $area->nombre }}"
                                        onclick="event.preventDefault(); systemConfirm('{{ $area->activo ? '¿Desactivar esta área?' : '¿Deseas activar nuevamente esta área?' }}').then(confirmed => { if(confirmed) this.closest('form').submit(); }); return false;">
                                        <i class="fas {{ $area->activo ? 'fa-power-off' : 'fa-check' }}"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-4">No se encontraron áreas con los criterios seleccionados</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
            <x-table-pagination :paginator="$areas" label="áreas" />
        </div>
    </div>
</div>
@endsection
