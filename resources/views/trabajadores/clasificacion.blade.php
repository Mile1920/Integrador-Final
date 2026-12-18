@extends('layouts.app')
@section('title', 'Clasificación de Trabajadores')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header card-header-primary">
                <h4 class="card-title">Clasificación de Trabajadores</h4>
                <p class="card-category">Filtrar trabajadores por turno y nivel</p>
            </div>
            <div class="card-body">
                <form method="GET" action="{{ route('trabajadores.clasificacion') }}">
                    <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
                    <div class="row" style="row-gap: 12px;">
                        <div class="col-md-3">
                            <div class="form-group mb-0">
                                <label for="q">Buscar</label>
                                <input type="text" name="q" id="q" class="form-control" value="{{ request('q') }}" placeholder="Nombre, apellidos, CI o área...">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group mb-0">
                                <label for="turno">Turno</label>
                                <select name="turno" id="turno" class="form-control">
                                    <option value="">Todos los turnos</option>
                                    <option value="mañana" {{ request('turno') == 'mañana' ? 'selected' : '' }}>Mañana</option>
                                    <option value="tarde" {{ request('turno') == 'tarde' ? 'selected' : '' }}>Tarde</option>
                                    <option value="noche" {{ request('turno') == 'noche' ? 'selected' : '' }}>Noche</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group mb-0">
                                <label for="cargo_id">Cargo</label>
                                <select name="cargo_id" id="cargo_id" class="form-control">
                                    <option value="">Todos los cargos</option>
                                    @foreach($cargos as $cargo)
                                        <option value="{{ $cargo->id }}" {{ request('cargo_id') == $cargo->id ? 'selected' : '' }}>{{ $cargo->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group mb-0">
                                <label for="area_id">Área</label>
                                <select name="area_id" id="area_id" class="form-control">
                                    <option value="">Todas las áreas</option>
                                    @foreach($areas as $area)
                                        <option value="{{ $area->id }}" {{ request('area_id') == $area->id ? 'selected' : '' }}>{{ $area->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group mb-0">
                                <label for="observacion">Observación</label>
                                <select name="observacion" id="observacion" class="form-control">
                                    <option value="">Todas las observaciones</option>
                                    @foreach($observaciones as $obs)
                                        <option value="{{ $obs }}" {{ request('observacion') == $obs ? 'selected' : '' }}>{{ $obs }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-12 text-right">
                            <button type="submit" class="btn btn-primary">Filtrar</button>
                            <a href="{{ route('trabajadores.clasificacion') }}" class="btn btn-secondary">Limpiar</a>
                        </div>
                    </div>
                </form>

                <hr>

                @php $ordenActual = $currentOrden ?? request('orden', 'ap_paterno_asc'); @endphp
                <x-table-toolbar :paginator="$trabajadores" label="trabajadores" />

                @if($trabajadores->isEmpty())
                    <div class="alert alert-warning" role="alert">
                        No se encontraron trabajadores con los filtros seleccionados.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover table-actions-last">
                            <thead class="text-primary">
                                <tr>
                                    <x-sortable-th asc-key="id_asc" desc-key="id_desc" sort-param="orden" label="ID" :current-sort="$ordenActual" />
                                    <x-sortable-th asc-key="nombre_asc" desc-key="nombre_desc" sort-param="orden" label="Nombre" :current-sort="$ordenActual" />
                                    <x-sortable-th asc-key="ap_paterno_asc" desc-key="ap_paterno_desc" sort-param="orden" label="Apellido Paterno" :current-sort="$ordenActual" />
                                    <x-sortable-th asc-key="ap_materno_asc" desc-key="ap_materno_desc" sort-param="orden" label="Apellido Materno" :current-sort="$ordenActual" />
                                    <x-sortable-th asc-key="ci_asc" desc-key="ci_desc" sort-param="orden" label="CI" :current-sort="$ordenActual" />
                                    <th>Cargo</th>
                                    <th>Área</th>
                                    <th>Turno</th>
                                    <x-sortable-th asc-key="estado_asc" desc-key="estado_desc" sort-param="orden" label="Estado" :current-sort="$ordenActual" />
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($trabajadores as $trabajador)
                                    <tr>
                                        <td>{{ $trabajador->id }}</td>
                                        <td><strong>{{ $trabajador->nombre }}</strong></td>
                                        <td>{{ $trabajador->ap_paterno ?? '-' }}</td>
                                        <td>{{ $trabajador->ap_materno ?? '-' }}</td>
                                        <td>{{ $trabajador->ci }}</td>
                                        <td>{{ $trabajador->cargo->nombre ?? 'N/A' }}</td>
                                        <td>{{ $trabajador->area->nombre ?? 'N/A' }}</td>
                                        <td><span class="badge badge-info">{{ ucfirst($trabajador->turno) }}</span></td>
                                        <td>
                                            @if($trabajador->activo)
                                                <span class="badge badge-success">Activo</span>
                                            @else
                                                <span class="badge badge-secondary">Inactivo</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ route('trabajadores.show', $trabajador) }}" class="btn btn-outline-info btn-sm">
                                                <i class="fas fa-eye"></i> Ver detalles
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <x-table-pagination :paginator="$trabajadores" label="trabajadores" />
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
