@extends('layouts.app')
@section('title', isset($area) ? 'Editar Área' : 'Nueva Área')

@section('content')
<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card">
            <div class="card-header card-header-primary">
                <h4 class="card-title">{{ isset($area) ? 'Editar Área' : 'Crear Nueva Área' }}</h4>
            </div>
            <div class="card-body">
                <form action="{{ isset($area) ? route('areas.update', $area) : route('areas.store') }}" method="POST">
                    @csrf
                    @if(isset($area)) @method('PUT') @endif

                    <div class="form-group">
                        <label>Nombre del Área *</label>
                        <input type="text" name="nombre" class="form-control @error('nombre') is-invalid @enderror" value="{{ old('nombre', $area->nombre ?? '') }}" required maxlength="150" placeholder="Ej: Operaciones, Seguridad">
                        @error('nombre') <small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small> @enderror
                    </div>

                    <div class="form-group">
                        <label>Nivel (opcional)</label>
                        <input type="text" name="nivel" class="form-control @error('nivel') is-invalid @enderror" value="{{ old('nivel', $area->nivel ?? '') }}" maxlength="100" placeholder="Ej: Nivel -60, Subterráneo">
                        @error('nivel') <small class="text-danger font-weight-bold d-block mt-1">{{ $message }}</small> @enderror
                    </div>

                    <div class="text-right mt-4">
                        <a href="{{ route('areas.index') }}" class="btn btn-default btn-round">Cancelar</a>
                        <button type="submit" class="btn btn-primary btn-round">
                            {{ isset($area) ? 'Actualizar' : 'Crear Área' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
