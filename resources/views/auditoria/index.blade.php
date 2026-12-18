@extends('layouts.app')
@section('title', 'Auditoría y Seguridad')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header card-header-primary">
                <h4 class="card-title">
                    <i class="fas fa-shield-alt"></i> Auditoría y Seguridad
                </h4>
                <p class="card-category">Registro de eventos y actividades del sistema</p>
            </div>
            <div class="card-body">
                <form method="GET" class="row mb-3" style="row-gap: 10px;">
                    <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
                    <div class="col-12 col-sm-6 col-lg-2 mb-2">
                        <label>Acción</label>
                        <select name="accion" class="form-control" onchange="this.form.submit()">
                            <option value="">Todas</option>
                            @foreach($acciones as $a)
                                <option value="{{ $a }}" {{ request('accion') == $a ? 'selected' : '' }}>{{ $a }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-2 mb-2">
                        <label>Tabla</label>
                        <select name="tabla" class="form-control" onchange="this.form.submit()">
                            <option value="">Todas</option>
                            @foreach($tablas as $t)
                                <option value="{{ $t }}" {{ request('tabla') == $t ? 'selected' : '' }}>{{ $t }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-2 mb-2">
                        <label>Desde</label>
                        <input type="date" name="desde" class="form-control" value="{{ request('desde') }}" onchange="this.form.submit()">
                    </div>
                    <div class="col-12 col-sm-6 col-lg-2 mb-2">
                        <label>Hasta</label>
                        <input type="date" name="hasta" class="form-control" value="{{ request('hasta') }}" onchange="this.form.submit()">
                    </div>
                    <div class="col-12 col-sm-8 col-lg-2 mb-2">
                        <label>Buscar</label>
                        <div class="input-group">
                            <input type="text" name="busqueda" class="form-control" placeholder="Usuario, CI, IP o detalle..." value="{{ request('busqueda') }}">
                            <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                        </div>
                    </div>
                    <div class="col-12 col-sm-4 col-lg-2 d-flex align-items-end mb-2">
                        <a href="{{ route('auditoria.index') }}" class="btn btn-secondary w-100 m-0"><i class="fas fa-times"></i> Limpiar</a>
                    </div>
                </form>

                @php
                    $sortOptions = [
                        'Fecha' => 'Fecha/Hora',
                        'Id_Auditoria' => 'ID',
                        'nombre' => 'Nombre',
                        'ap_paterno' => 'Apellido Paterno',
                        'ap_materno' => 'Apellido Materno',
                        'ci' => 'CI',
                        'Accion' => 'Acción',
                        'Tabla_Afectada' => 'Tabla',
                    ];
                @endphp
                <x-table-toolbar
                    :paginator="$logs"
                    :sort-options="$sortOptions"
                    :current-sort="$sort['key']"
                    :current-dir="$sort['dir']"
                    default-sort="Fecha"
                    default-dir="desc"
                    label="registros de auditoría"
                />

                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead class="table-dark">
                            <tr>
                                <x-sortable-th column="Id_Auditoria" label="ID" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="Fecha" label="Fecha/Hora" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="nombre" label="Nombre" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="ap_paterno" label="Apellido Paterno" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="ap_materno" label="Apellido Materno" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="ci" label="CI" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="Accion" label="Acción" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="Tabla_Afectada" label="Tabla" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="Id_Registro" label="Registro" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <x-sortable-th column="IP_Origen" label="IP Origen" :current-sort="$sort['key']" :current-dir="$sort['dir']" />
                                <th>Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logs as $log)
                            @php
                                $u = $log->usuario;
                                $t = $u?->trabajador;
                                $pNombre = $t?->nombre ?? $u?->nombre ?? $u?->name ?? 'Sistema';
                                $pPat = $t?->ap_paterno ?? $u?->ap_paterno ?? '-';
                                $pMat = $t?->ap_materno ?? $u?->ap_materno ?? '-';
                                $pCi = $t?->ci ?? $u?->ci ?? '-';
                            @endphp
                            <tr>
                                <td>{{ $log->Id_Auditoria }}</td>
                                <td>{{ $log->Fecha ? $log->Fecha->format('d/m/Y H:i:s') : '-' }}</td>
                                <td>{{ $pNombre }}</td>
                                <td>{{ $pPat }}</td>
                                <td>{{ $pMat }}</td>
                                <td>{{ $pCi }}</td>
                                <td>
                                    @php
                                        $badge = match($log->Accion) {
                                            'INICIO_SESION', 'CIERRE_SESION' => 'info',
                                            'CREAR', 'CREAR_SENSOR' => 'success',
                                            'ACTUALIZAR' => 'warning',
                                            'ELIMINAR' => 'danger',
                                            default => 'secondary',
                                        };
                                    @endphp
                                    <span class="badge badge-{{ $badge }}">{{ $log->Accion }}</span>
                                </td>
                                <td><code>{{ $log->Tabla_Afectada }}</code></td>
                                <td>{{ $log->Id_Registro ?? '-' }}</td>
                                <td><small>{{ $log->IP_Origen ?? '-' }}</small></td>
                                <td><small>{{ Str::limit($log->Detalle, 60) }}</small></td>
                            </tr>
                            @empty
                            <tr><td colspan="11" class="text-center py-4">No hay registros de auditoría</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-table-pagination :paginator="$logs" label="registros de auditoría" />
            </div>
            <div class="card-footer d-flex justify-content-between">
                @hasrole('administrador-principal')
                    <form method="POST" action="{{ route('auditoria.limpiar') }}" onsubmit="return confirm('¿Eliminar logs anteriores a 3 meses?')">
                        @csrf
                        <button type="submit" class="btn btn-danger btn-sm">
                            <i class="fas fa-trash"></i> Limpiar logs antiguos
                        </button>
                    </form>
                @endhasrole
                <a href="{{ route('dashboard') }}" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
