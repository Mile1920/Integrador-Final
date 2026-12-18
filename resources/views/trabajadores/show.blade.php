@extends('layouts.app')
@section('title', 'Detalle del Trabajador')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header card-header-primary d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px;">
                <div class="d-flex align-items-center" style="gap: 14px;">
                    <img src="{{ $trabajador->foto_url }}"
                         onerror="this.onerror=null;this.src='{{ asset('img/default-avatar.svg') }}';"
                         alt="Fotografía de {{ $trabajador->nombre_completo }}"
                         style="width:56px;height:56px;object-fit:cover;border-radius:50%;border:2px solid rgba(255,255,255,0.65);background:var(--bg);">
                    <div>
                        <h4 class="card-title mb-0">{{ $trabajador->nombre_completo }}</h4>
                        <p class="card-category mb-0">
                            Ficha de consulta completa (solo lectura)
                            <span class="badge badge-{{ $trabajador->activo ? 'success' : 'secondary' }} ml-2">
                                {{ $trabajador->activo ? 'ACTIVO' : 'INACTIVO' }}
                            </span>
                        </p>
                    </div>
                </div>
                <div>
                    <a href="{{ route('trabajadores.index') }}" class="btn btn-outline-light btn-sm">
                        <i class="fas fa-arrow-left"></i> Volver a trabajadores
                    </a>
                </div>
            </div>

            <div class="card-body">
                <div class="row">
                    {{-- A. Información personal --}}
                    <div class="col-lg-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0"><i class="fas fa-id-card"></i> A. Información Personal</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3" style="gap: 16px;">
                                    <img src="{{ $trabajador->foto_url }}"
                                         onerror="this.onerror=null;this.src='{{ asset('img/default-avatar.svg') }}';"
                                         alt="Fotografía de {{ $trabajador->nombre_completo }}"
                                         style="width:88px;height:88px;object-fit:cover;border-radius:12px;border:2px solid var(--border);background:var(--bg);">
                                    <div>
                                        <div class="detail-kv-label">Nombre Completo</div>
                                        <div class="detail-kv-value">{{ $trabajador->nombre_completo }}</div>
                                    </div>
                                </div>
                                <div class="detail-kv-list">
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Nombre</span>
                                        <span class="detail-kv-value">{{ $trabajador->nombre ?? '—' }}</span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Apellido Paterno</span>
                                        <span class="detail-kv-value">{{ $trabajador->ap_paterno ?? '—' }}</span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Apellido Materno</span>
                                        <span class="detail-kv-value">{{ $trabajador->ap_materno ?: 'No registrado' }}</span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Carnet de Identidad (CI)</span>
                                        <span class="detail-kv-value">{{ $trabajador->ci ?? '—' }}</span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Fecha de Nacimiento</span>
                                        <span class="detail-kv-value">
                                            @if($trabajador->fecha_nacimiento)
                                                {{ $trabajador->fecha_nacimiento->format('d/m/Y') }} ({{ $trabajador->edad }} años)
                                            @else
                                                No registrada
                                            @endif
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- B. Información laboral --}}
                    <div class="col-lg-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0"><i class="fas fa-hard-hat"></i> B. Información Laboral</h5>
                            </div>
                            <div class="card-body">
                                <div class="detail-kv-list">
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">ID de Trabajador</span>
                                        <span class="detail-kv-value">#{{ $trabajador->id }}</span>
                                    </div>
                                    @if($trabajador->n_ficha || $trabajador->pin)
                                        <div class="detail-kv-item">
                                            <span class="detail-kv-label">N° Ficha / PIN</span>
                                            <span class="detail-kv-value">
                                                {{ collect([$trabajador->n_ficha ? 'Ficha: ' . $trabajador->n_ficha : null, $trabajador->pin ? 'PIN: ' . $trabajador->pin : null])->filter()->implode(' · ') }}
                                            </span>
                                        </div>
                                    @endif
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Cargo</span>
                                        <span class="detail-kv-value">
                                            {{ $trabajador->cargo->nombre ?? 'Sin cargo asignado' }}
                                            @if($trabajador->cargo?->tipo)
                                                <small class="text-muted">({{ ucfirst($trabajador->cargo->tipo) }})</small>
                                            @endif
                                        </span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Área de Trabajo</span>
                                        <span class="detail-kv-value">{{ $trabajador->area->nombre ?? 'Sin área asignada' }}</span>
                                    </div>
                                    @if($trabajador->area?->nivel)
                                        <div class="detail-kv-item">
                                            <span class="detail-kv-label">Nivel o Sección Asignada</span>
                                            <span class="detail-kv-value">{{ $trabajador->area->nivel }}</span>
                                        </div>
                                    @endif
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Fecha de Ingreso</span>
                                        <span class="detail-kv-value">
                                            {{ $trabajador->fecha_ingreso ? $trabajador->fecha_ingreso->format('d/m/Y') : 'No registrada' }}
                                        </span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Turno</span>
                                        <span class="detail-kv-value">{{ $trabajador->turno ? ucfirst($trabajador->turno) : 'No asignado' }}</span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Estado Laboral</span>
                                        <span class="detail-kv-value">
                                            <span class="badge badge-{{ $trabajador->activo ? 'success' : 'secondary' }}">
                                                {{ $trabajador->activo ? 'ACTIVO' : 'INACTIVO' }}
                                            </span>
                                        </span>
                                    </div>
                                    @if(!empty($responsableArea))
                                        <div class="detail-kv-item">
                                            <span class="detail-kv-label">Responsable del Área</span>
                                            <span class="detail-kv-value">{{ $responsableArea->nombre_completo }} (CI: {{ $responsableArea->ci }})</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- C. Información de contacto --}}
                    <div class="col-lg-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0"><i class="fas fa-address-book"></i> C. Información de Contacto</h5>
                            </div>
                            <div class="card-body">
                                <div class="detail-kv-list">
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Teléfono / Celular</span>
                                        <span class="detail-kv-value">{{ $trabajador->celular ?: 'No registrado' }}</span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Correo Electrónico</span>
                                        <span class="detail-kv-value">{{ $trabajador->email ?: 'No registrado' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- D. Información relacionada con el sistema --}}
                    <div class="col-lg-6 mb-4">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0"><i class="fas fa-server"></i> D. Información del Sistema</h5>
                            </div>
                            <div class="card-body">
                                <div class="detail-kv-list">
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Usuario Asociado</span>
                                        <span class="detail-kv-value">
                                            @if($trabajador->user)
                                                {{ $trabajador->user->nombre_completo }} ({{ $trabajador->user->email }})
                                                <div class="mt-1">
                                                    @foreach($trabajador->user->getRoleNames() as $roleName)
                                                        <span class="badge badge-info">{{ $roleName }}</span>
                                                    @endforeach
                                                </div>
                                            @else
                                                Sin usuario asociado
                                            @endif
                                        </span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Fecha de Registro</span>
                                        <span class="detail-kv-value">{{ $trabajador->created_at ? $trabajador->created_at->format('d/m/Y H:i') : '—' }}</span>
                                    </div>
                                    <div class="detail-kv-item">
                                        <span class="detail-kv-label">Última Actualización</span>
                                        <span class="detail-kv-value">{{ $trabajador->updated_at ? $trabajador->updated_at->format('d/m/Y H:i') : '—' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Registros relacionados reales --}}
                <div class="row">
                    <div class="col-lg-4 mb-3">
                        <div class="card h-100">
                            <div class="card-header">
                                <h6 class="card-title mb-0"><i class="fas fa-clock"></i> Asistencia Reciente ({{ $totales['ingresos'] }})</h6>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0">
                                        <thead>
                                            <tr>
                                                <th>Fecha</th>
                                                <th>Tipo</th>
                                                <th>Área</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($ingresos as $ing)
                                                <tr>
                                                    <td>{{ optional($ing->registrado_en)->format('d/m/Y H:i') ?? optional($ing->created_at)->format('d/m/Y H:i') }}</td>
                                                    <td>
                                                        <span class="badge badge-{{ $ing->tipo === 'ingreso' ? 'success' : 'warning' }}">
                                                            {{ ucfirst($ing->tipo) }}
                                                        </span>
                                                    </td>
                                                    <td>{{ $ing->area->nombre ?? '—' }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="3" class="text-center text-muted py-3">Sin registros de asistencia</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 mb-3">
                        <div class="card h-100">
                            <div class="card-header">
                                <h6 class="card-title mb-0"><i class="fas fa-exclamation-triangle"></i> Incidentes ({{ $totales['incidentes'] }})</h6>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0">
                                        <thead>
                                            <tr>
                                                <th>Fecha</th>
                                                <th>Gravedad</th>
                                                <th>Estado</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($incidentes as $inc)
                                                <tr>
                                                    <td>{{ optional($inc->fecha_reporte ?? $inc->created_at)->format('d/m/Y H:i') }}</td>
                                                    <td>{{ ucfirst($inc->gravedad) }}</td>
                                                    <td>{{ ucfirst(str_replace('_', ' ', $inc->estado)) }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="3" class="text-center text-muted py-3">Sin incidentes relacionados</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 mb-3">
                        <div class="card h-100">
                            <div class="card-header">
                                <h6 class="card-title mb-0"><i class="fas fa-tools"></i> Solicitudes ({{ $totales['solicitudes'] }})</h6>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0">
                                        <thead>
                                            <tr>
                                                <th>Herramienta</th>
                                                <th>Cant.</th>
                                                <th>Estado</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($solicitudesHerramientas as $sol)
                                                <tr>
                                                    <td>{{ $sol->herramienta }}</td>
                                                    <td>{{ $sol->cantidad }}</td>
                                                    <td>{{ ucfirst($sol->estado) }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="3" class="text-center text-muted py-3">Sin solicitudes de herramientas</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-3 d-flex justify-content-end">
                    <a href="{{ route('trabajadores.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Volver a trabajadores
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
