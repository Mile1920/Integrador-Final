@extends('layouts.app')
@section('title', 'Gestión de Cargos')

@section('content')
<div class="card">
    <div class="card-header card-header-primary d-flex align-items-center justify-content-between flex-wrap" style="gap: 10px;">
        <div>
            <h4 class="card-title mb-0">Cargos Registrados</h4>
            <p class="card-category mb-0">Todos los cargos (activos e inactivos)</p>
        </div>
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
            <a href="{{ route('dashboard') }}" class="btn btn-outline-light btn-sm">
                <i class="fas fa-arrow-left"></i> Volver al Dashboard
            </a>
            <a href="{{ route('cargos.create') }}" class="btn btn-success btn-sm"
               data-toggle="tooltip" data-placement="top" title="Crear un nuevo cargo en el sistema">
                <i class="fas fa-plus"></i> Nuevo Cargo
            </a>
        </div>
    </div>
    <div class="card-body">
        <!-- Barra de búsqueda y filtración -->
        <form method="GET" action="{{ route('cargos.index') }}" class="mb-3" role="search" aria-label="Buscar y filtrar cargos">
            <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
            <div class="row align-items-center" style="row-gap: 12px;">
                <div class="col-12 col-md-6 col-lg-3">
                    <input list="cargo-names" type="text" name="q" value="{{ request('q') }}" class="form-control w-100" placeholder="Buscar por nombre del cargo o descripción..." aria-label="Buscar por nombre o descripción" autocomplete="off">
                    <datalist id="cargo-names">
                        @isset($suggestions)
                            @foreach($suggestions as $s)
                                <option value="{{ $s }}">
                            @endforeach
                        @endisset
                    </datalist>
                </div>
                <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                    <select name="tipo" class="form-control w-100" title="Filtrar por tipo de cargo" aria-label="Filtrar por tipo de cargo">
                        <option value="">-- Todos los Tipos --</option>
                        <option value="mina" @if(request('tipo') === 'mina') selected @endif>Mina</option>
                        <option value="mantenimiento" @if(request('tipo') === 'mantenimiento') selected @endif>Mantenimiento</option>
                        <option value="administrativo" @if(request('tipo') === 'administrativo') selected @endif>Administrativo</option>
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
                        <option value="tipo" @if(request('orden') === 'tipo') selected @endif>Tipo</option>
                        <option value="estado" @if(request('orden') === 'estado') selected @endif>Estado</option>
                    </select>
                </div>
                <div class="col-12 col-lg-3 d-flex align-items-center flex-wrap" style="gap: 8px;">
                    <button class="btn btn-primary flex-fill m-0" type="submit" data-toggle="tooltip" data-placement="top" title="Buscar cargos">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                    <a href="{{ route('cargos.index') }}" class="btn btn-secondary flex-fill m-0" data-toggle="tooltip" data-placement="top" title="Limpiar filtros y mostrar todos">
                        <i class="fas fa-times"></i> Limpiar
                    </a>
                </div>
            </div>
        </form>

        @php
            $ordenActual = $currentOrden ?? request('orden', 'nombre_asc');
            $resetOrdenUrl = route('cargos.index', \Illuminate\Support\Arr::except(request()->query(), ['orden', 'page']));
        @endphp
        <x-table-toolbar :paginator="$cargos" label="cargos" />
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
                        <x-sortable-th asc-key="tipo_asc" desc-key="tipo_desc" sort-param="orden" label="Tipo" :current-sort="$ordenActual" />
                        <th>Descripción</th>
                        <x-sortable-th asc-key="fecha_asc" desc-key="fecha_desc" sort-param="orden" label="Fecha Registro" :current-sort="$ordenActual" />
                        <x-sortable-th asc-key="estado_asc" desc-key="estado_desc" sort-param="orden" label="Estado" :current-sort="$ordenActual" />
                        <th style="min-width: 130px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cargos as $cargo)
                    <tr class="{{ !$cargo->activo ? 'table-secondary' : '' }}">
                        <td>{{ $cargo->id }}</td>
                        <td><strong>{{ $cargo->nombre }}</strong></td>
                        <td>
                            <span class="badge badge-info">{{ ucfirst($cargo->tipo) }}</span>
                        </td>
                        <td>{{ $cargo->descripcion ? Str::limit($cargo->descripcion, 60) : '-' }}</td>
                        <td>{{ $cargo->created_at ? $cargo->created_at->format('d/m/Y') : '-' }}</td>
                        <td>
                            <span class="badge badge-{{ $cargo->activo ? 'success' : 'secondary' }} badge-pill">
                                {{ $cargo->activo ? 'ACTIVO' : 'INACTIVO' }}
                            </span>
                        </td>
                        <td>
                            <div class="d-inline-flex align-items-center" style="gap: 6px;">
                                <a href="{{ route('cargos.edit', $cargo) }}" class="btn btn-warning btn-sm"
                                   data-toggle="tooltip" data-placement="top" title="Editar cargo" aria-label="Editar {{ $cargo->nombre }}" @if(!$cargo->activo) disabled @endif>
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('cargos.destroy', $cargo) }}" method="POST" class="d-inline m-0">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-{{ $cargo->activo ? 'danger' : 'success' }} btn-sm"
                                        data-toggle="tooltip" data-placement="top" title="{{ $cargo->activo ? 'Desactivar cargo' : 'Reactivar cargo' }}"
                                        aria-label="{{ $cargo->activo ? 'Desactivar' : 'Reactivar' }} {{ $cargo->nombre }}"
                                        onclick="event.preventDefault(); systemConfirm('{{ $cargo->activo ? '¿Desactivar este cargo?' : '¿Deseas activar nuevamente este cargo?' }}').then(confirmed => { if(confirmed) this.closest('form').submit(); }); return false;">
                                        <i class="fas {{ $cargo->activo ? 'fa-power-off' : 'fa-check' }}"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="7" class="text-center py-4">No se encontraron cargos con los criterios seleccionados</td></tr>
                    @endforelse
                </tbody>
            </table>
            <x-table-pagination :paginator="$cargos" label="cargos" />
        </div>
    </div>
</div>
@endsection
