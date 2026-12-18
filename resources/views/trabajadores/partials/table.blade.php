@php
    $ordenActual = $currentOrden ?? request('orden', 'recientes');
    $resetOrdenUrl = route('trabajadores.index', \Illuminate\Support\Arr::except(request()->query(), ['orden', 'page']));
@endphp

<x-table-toolbar :paginator="$trabajadores" label="trabajadores">
    @if($ordenActual !== 'recientes')
        <a href="{{ $resetOrdenUrl }}" class="btn btn-outline-secondary btn-sm m-0" title="Restablecer orden predeterminado">
            <i class="fas fa-undo" aria-hidden="true"></i> Restablecer orden
        </a>
    @endif
</x-table-toolbar>

<div class="table-responsive">
    <table class="table table-hover align-middle table-actions-last table-workers-compact">
        <thead class="text-primary">
            <tr>
                <x-sortable-th asc-key="id_asc" desc-key="id_desc" sort-param="orden" label="ID" :current-sort="$ordenActual" />
                <x-sortable-th asc-key="nombre_asc" desc-key="nombre_desc" sort-param="orden" label="Nombre" :current-sort="$ordenActual" />
                <x-sortable-th asc-key="ap_paterno_asc" desc-key="ap_paterno_desc" sort-param="orden" label="Apellido Paterno" :current-sort="$ordenActual" />
                <x-sortable-th asc-key="ap_materno_asc" desc-key="ap_materno_desc" sort-param="orden" label="Apellido Materno" :current-sort="$ordenActual" />
                <x-sortable-th asc-key="ci_asc" desc-key="ci_desc" sort-param="orden" label="CI" :current-sort="$ordenActual" />
                <th>Área</th>
                <th>Cargo</th>
                <x-sortable-th asc-key="estado_asc" desc-key="estado_desc" sort-param="orden" label="Estado" :current-sort="$ordenActual" />
                <th class="text-right">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse($trabajadores as $t)
            <tr>
                <td class="worker-col-id">{{ $t->id }}</td>
                <td class="worker-col-name"><strong>{{ $t->nombre }}</strong></td>
                <td class="worker-col-name">{{ $t->ap_paterno ?? '-' }}</td>
                <td class="worker-col-name">{{ $t->ap_materno ?: '-' }}</td>
                <td class="worker-col-ci">{{ $t->ci }}</td>
                <td class="worker-col-meta">{{ $t->area->nombre ?? '-' }}</td>
                <td class="worker-col-meta">{{ $t->cargo->nombre ?? '-' }}</td>
                <td class="worker-col-estado">
                    <span class="badge badge-{{ $t->activo ? 'success' : 'secondary' }}">
                        {{ $t->activo ? 'ACTIVO' : 'INACTIVO' }}
                    </span>
                </td>
                <td class="worker-actions-cell">
                    <div class="d-inline-flex align-items-center justify-content-end flex-nowrap" style="gap:5px;">
                        <a href="{{ route('trabajadores.show', $t) }}"
                           class="btn btn-outline-info btn-sm btn-worker-action"
                           data-toggle="tooltip" data-placement="top" title="Visualizar información completa"
                           aria-label="Visualizar información completa de {{ $t->nombre_completo }}">
                            <i class="fas fa-eye" aria-hidden="true"></i>
                        </a>

                        @hasrole('administrador-principal')
                            <a href="{{ $t->activo ? route('trabajadores.edit', $t) : '#' }}"
                               class="btn btn-warning btn-sm btn-worker-action @if(!$t->activo) disabled @endif"
                               data-toggle="tooltip" data-placement="top" title="{{ $t->activo ? 'Editar trabajador' : 'Trabajador inactivo' }}"
                               aria-label="Editar {{ $t->nombre_completo }}"
                               @if(!$t->activo) aria-disabled="true" tabindex="-1" onclick="return false;" @endif>
                                <i class="fas fa-edit" aria-hidden="true"></i>
                            </a>

                            <form action="{{ route('trabajadores.destroy', $t) }}" method="POST" class="d-inline m-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="btn btn-{{ $t->activo ? 'danger' : 'success' }} btn-sm btn-worker-action confirm-form-action"
                                        data-toggle="tooltip" data-placement="top" title="{{ $t->activo ? 'Desactivar trabajador' : 'Activar trabajador' }}"
                                        aria-label="{{ $t->activo ? 'Desactivar' : 'Activar' }} {{ $t->nombre_completo }}"
                                        data-confirm-message="{{ $t->activo ? '¿Desactivar a ' . $t->nombre_completo . '?' : '¿Activar a ' . $t->nombre_completo . '?' }}">
                                    <i class="fas {{ $t->activo ? 'fa-user-slash' : 'fa-user-check' }}" aria-hidden="true"></i>
                                </button>
                            </form>
                        @endhasrole

                        <button type="button"
                                class="btn btn-info btn-sm btn-worker-action"
                                data-toggle="tooltip" data-placement="top" title="Registrar ingreso de {{ $t->nombre_completo }}"
                                aria-label="Registrar ingreso de {{ $t->nombre_completo }}"
                                data-worker-action="ingreso" data-worker-id="{{ $t->id }}" data-worker-name="{{ $t->nombre_completo }}">
                            <i class="fas fa-sign-in-alt" aria-hidden="true"></i>
                        </button>

                        <button type="button"
                                class="btn btn-secondary btn-sm btn-worker-action"
                                data-toggle="tooltip" data-placement="top" title="Registrar salida de {{ $t->nombre_completo }}"
                                aria-label="Registrar salida de {{ $t->nombre_completo }}"
                                data-worker-action="salida" data-worker-id="{{ $t->id }}" data-worker-name="{{ $t->nombre_completo }}">
                            <i class="fas fa-sign-out-alt" aria-hidden="true"></i>
                        </button>

                        <form action="{{ route('trabajadores.sos', $t) }}" method="POST" class="d-inline m-0">
                            @csrf
                            <button type="submit"
                                    class="btn btn-outline-danger btn-sm btn-worker-action btn-worker-sos confirm-form-action"
                                    data-toggle="tooltip" data-placement="top" title="Enviar alerta SOS"
                                    aria-label="Enviar SOS por {{ $t->nombre_completo }}"
                                    data-confirm-message="¿Enviar SOS por {{ $t->nombre_completo }}?">
                                SOS
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="text-center py-4">No hay trabajadores registrados</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <x-table-pagination :paginator="$trabajadores" label="trabajadores" />
</div>
