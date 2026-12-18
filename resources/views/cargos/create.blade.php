@extends('layouts.app')
@section('title', isset($cargo) ? 'Editar Cargo' : 'Nuevo Cargo')

@section('content')
<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card">
            <div class="card-header card-header-primary">
                <h4 class="card-title">
                    {{ isset($cargo) ? 'Editar Cargo' : 'Crear Nuevo Cargo' }}
                </h4>
            </div>
            <div class="card-body">
                <form action="{{ isset($cargo) ? route('cargos.update', $cargo) : route('cargos.store') }}" method="POST">
                    @csrf
                    @if(isset($cargo)) @method('PUT') @endif

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Nombre del Cargo *</label>
                                <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror" value="{{ old('nombre', $cargo->nombre ?? '') }}" required maxlength="150" placeholder="Ej: Ingeniero, Operador">
                                @error('nombre') <small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small> @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Tipo *</label>
                                <select name="tipo" class="form-control @error('tipo') is-invalid @enderror" required>
                                    <option value="">-- Selecciona un tipo --</option>
                                    <option value="mina" {{ old('tipo', $cargo->tipo ?? '') == 'mina' ? 'selected' : '' }}>Mina</option>
                                    <option value="mantenimiento" {{ old('tipo', $cargo->tipo ?? '') == 'mantenimiento' ? 'selected' : '' }}>Mantenimiento</option>
                                    <option value="administrativo" {{ old('tipo', $cargo->tipo ?? '') == 'administrativo' ? 'selected' : '' }}>Administrativo</option>
                                </select>
                                @error('tipo') <small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small> @enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Descripción (opcional)</label>
                        <textarea name="descripcion" class="form-control @error('descripcion') is-invalid @enderror" rows="4" maxlength="500" placeholder="Describe las responsabilidades del cargo...">{{ old('descripcion', $cargo->descripcion ?? '') }}</textarea>
                        @error('descripcion') <small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small> @enderror
                    </div>

                    <div class="text-right mt-4">
                        <a href="{{ route('cargos.index') }}" class="btn btn-default btn-round">Cancelar</a>
                        <button type="submit" class="btn btn-primary btn-round">
                            {{ isset($cargo) ? 'Actualizar Cargo' : 'Crear Cargo' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
