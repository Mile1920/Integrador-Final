@extends('layouts.app')
@section('title', 'Registrar Trabajador')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header card-header-primary">
                <h4 class="card-title">Nuevo Trabajador</h4>
                <p class="card-category">Se creará usuario automático y se enviarán credenciales al correo del trabajador</p>
            </div>
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger mb-4">
                        <strong><i class="fas fa-exclamation-triangle mr-1"></i> No se pudo guardar el registro. Por favor corrige lo siguiente:</strong>
                        <ul class="mb-0 mt-2 pl-4">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <form action="{{ route('trabajadores.store') }}" method="POST" enctype="multipart/form-data" novalidate>
                    @csrf

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Nombres *</label>
                                <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror" value="{{ old('nombre') }}" required data-letters-only="true" placeholder="Ej: Juan Carlos">
                                @error('nombre')<small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Apellido Paterno *</label>
                                <input type="text" name="ap_paterno" class="form-control @error('ap_paterno') is-invalid @enderror" value="{{ old('ap_paterno') }}" required data-letters-only="true" placeholder="Ej: Pérez">
                                @error('ap_paterno')<small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Apellido Materno</label>
                                <input type="text" name="ap_materno" class="form-control @error('ap_materno') is-invalid @enderror" value="{{ old('ap_materno') }}" data-letters-only="true" placeholder="Ej: Mamani">
                                @error('ap_materno')<small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>CI (Carnet de Identidad) *</label>
                                <input type="text" name="ci" class="form-control @error('ci') is-invalid @enderror" value="{{ old('ci') }}" required data-ci="true" inputmode="numeric" maxlength="15" placeholder="Ej: 8360821">
                                @error('ci')<small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small>@enderror
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="form-group">
                                <label>Email *</label>
                                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required placeholder="correo@ejemplo.com">
                                @error('email')<small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Celular</label>
                                <input type="text" name="celular" class="form-control @error('celular') is-invalid @enderror" value="{{ old('celular') }}" inputmode="tel" data-phone="true" maxlength="20" placeholder="Ej: 71234567">
                                @error('celular')<small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Fecha Nacimiento (Mayor de 18 años)</label>
                                <input type="date" name="fecha_nacimiento" class="form-control @error('fecha_nacimiento') is-invalid @enderror" value="{{ old('fecha_nacimiento') }}" max="{{ now()->subYears(18)->format('Y-m-d') }}" min="{{ now()->subYears(85)->format('Y-m-d') }}">
                                @error('fecha_nacimiento')<small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>PIN (N° Ficha)</label>
                                <input type="text" name="pin" class="form-control @error('pin') is-invalid @enderror" value="{{ old('pin') }}" maxlength="20" placeholder="Número de ficha del trabajador">
                                @error('pin')<small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small>@enderror
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group text-center">
                                <label>Foto de Perfil</label>
                                <div class="d-flex flex-column align-items-center">
                                    <div id="photoPreview" style="width:140px;height:140px;border-radius:50%;overflow:hidden;border:2px dashed var(--borde, #1F2A44);cursor:pointer;position:relative;background:var(--fondo, #0B1220);margin-bottom:8px;" onclick="document.getElementById('fotoInput').click();">
                                        <img id="photoImg" src="{{ asset('img/default-avatar.svg') }}" alt="Foto" style="width:100%;height:100%;object-fit:cover;">
                                        <div style="position:absolute;bottom:0;left:0;right:0;background:rgba(11,18,32,0.75);color:#fff;font-size:12px;padding:5px 4px;text-align:center;font-weight:600;">Subir foto</div>
                                    </div>
                                    <input type="file" id="fotoInput" name="foto_perfil" accept="image/jpeg,image/png,image/jpg,image/gif,image/webp" style="display:none;" onchange="previewFoto(event)">
                                </div>
                                @error('foto_perfil')<small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Área *</label>
                                <select name="area_id" class="form-control form-select @error('area_id') is-invalid @enderror" required>
                                    <option value="">Seleccionar</option>
                                    @foreach($areas as $area)
                                        <option value="{{ $area->id }}" {{ old('area_id') == $area->id ? 'selected' : '' }}>{{ $area->nombre }}</option>
                                    @endforeach
                                </select>
                                @error('area_id')<small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Cargo *</label>
                                <select name="cargo_id" class="form-control form-select @error('cargo_id') is-invalid @enderror" required>
                                    <option value="">Seleccionar</option>
                                    @foreach($cargos as $cargo)
                                        <option value="{{ $cargo->id }}" {{ old('cargo_id') == $cargo->id ? 'selected' : '' }}>{{ $cargo->nombre }}</option>
                                    @endforeach
                                </select>
                                @error('cargo_id')<small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Rol del Usuario *</label>
                                <select name="rol" class="form-control form-select @error('rol') is-invalid @enderror" required>
                                    <option value="trabajador" {{ old('rol', 'trabajador') == 'trabajador' ? 'selected' : '' }}>Trabajador</option>
                                    <option value="tecnico" {{ old('rol') == 'tecnico' ? 'selected' : '' }}>Técnico</option>
                                    <option value="administrador-area" {{ old('rol') == 'administrador-area' ? 'selected' : '' }}>Administrador Área</option>
                                    <option value="administrador-principal" {{ old('rol') == 'administrador-principal' ? 'selected' : '' }}>Administrador Principal</option>
                                </select>
                                @error('rol')<small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small>@enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Turno *</label>
                                <select name="turno" class="form-control form-select @error('turno') is-invalid @enderror" required>
                                    <option value="mañana" {{ old('turno', 'mañana') == 'mañana' ? 'selected' : '' }}>Mañana</option>
                                    <option value="tarde" {{ old('turno') == 'tarde' ? 'selected' : '' }}>Tarde</option>
                                    <option value="noche" {{ old('turno') == 'noche' ? 'selected' : '' }}>Noche</option>
                                </select>
                                @error('turno')<small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small>@enderror
                            </div>
                        </div>
                    </div>

                    <div class="text-right mt-4">
                        <a href="{{ route('trabajadores.index') }}" class="btn btn-default btn-round">Cancelar</a>
                        <button type="submit" class="btn btn-primary btn-round">
                            Crear Trabajador y Enviar Credenciales
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script>
function previewFoto(event) {
    const input = event.target;
    const file = input.files && input.files[0];
    if (!file) return;

    const validTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif', 'image/webp'];
    if (!validTypes.includes(file.type)) {
        if (typeof window.showError === 'function') {
            window.showError('La foto debe ser un archivo de imagen válido (JPEG, PNG, GIF o WEBP).');
        }
        input.value = '';
        return;
    }

    if (file.size > 2 * 1024 * 1024) {
        if (typeof window.showError === 'function') {
            window.showError('La foto seleccionada supera el límite máximo de 2 MB.');
        }
        input.value = '';
        return;
    }

    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('photoImg').src = e.target.result;
    };
    reader.readAsDataURL(file);
}
</script>
@endpush
@endsection
