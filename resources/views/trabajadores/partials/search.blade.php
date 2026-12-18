<form method="GET" action="{{ route('trabajadores.index') }}" role="search" aria-label="Buscar trabajadores" class="workers-filter-bar">
    <input type="hidden" name="per_page" value="{{ request('per_page', 10) }}">
    <div class="row align-items-center" style="row-gap: 10px;">
        <div class="col-12 col-md-6 col-lg-3">
            <input list="trabajador-names" type="text" name="q" value="{{ request('q') }}" class="form-control w-100" placeholder="Nombre, apellido, CI o código..." aria-label="Buscar por nombre, apellidos, CI, código o área" autocomplete="off">
            <datalist id="trabajador-names">
                @isset($suggestions)
                    @foreach($suggestions as $s)
                        <option value="{{ $s }}">
                    @endforeach
                @endisset
            </datalist>
        </div>
        <div class="col-12 col-sm-6 col-md-3 col-lg-2">
            <select name="cargo_id" class="form-control w-100" title="Filtrar por cargo" aria-label="Filtrar por cargo">
                <option value="">Todos los cargos</option>
                @foreach($cargos as $cargo)
                    <option value="{{ $cargo->id }}" @if(request('cargo_id') == $cargo->id) selected @endif>{{ $cargo->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-sm-6 col-md-3 col-lg-2">
            <select name="area_id" class="form-control w-100" title="Filtrar por área" aria-label="Filtrar por área">
                <option value="">Todas las áreas</option>
                @foreach($areas as $area)
                    <option value="{{ $area->id }}" @if(request('area_id') == $area->id) selected @endif>{{ $area->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-sm-6 col-md-3 col-lg-2">
            <select name="orden" class="form-control w-100" title="Ordenar resultados" aria-label="Ordenar resultados">
                <option value="recientes" @if(request('orden', 'recientes') === 'recientes') selected @endif>Más recientes</option>
                <option value="antiguos" @if(request('orden') === 'antiguos') selected @endif>Más antiguos</option>
                <option value="nombre_asc" @if(request('orden') === 'nombre_asc') selected @endif>Nombre (A-Z)</option>
                <option value="nombre_desc" @if(request('orden') === 'nombre_desc') selected @endif>Nombre (Z-A)</option>
                <option value="ap_paterno_asc" @if(request('orden') === 'ap_paterno_asc') selected @endif>Ap. Paterno (A-Z)</option>
                <option value="ap_paterno_desc" @if(request('orden') === 'ap_paterno_desc') selected @endif>Ap. Paterno (Z-A)</option>
                <option value="ap_materno_asc" @if(request('orden') === 'ap_materno_asc') selected @endif>Ap. Materno (A-Z)</option>
                <option value="ap_materno_desc" @if(request('orden') === 'ap_materno_desc') selected @endif>Ap. Materno (Z-A)</option>
                <option value="ci_asc" @if(request('orden') === 'ci_asc') selected @endif>CI (menor a mayor)</option>
                <option value="ci_desc" @if(request('orden') === 'ci_desc') selected @endif>CI (mayor a menor)</option>
                <option value="fecha_desc" @if(request('orden') === 'fecha_desc' || request('orden') === 'fecha') selected @endif>Fecha registro (recientes)</option>
                <option value="fecha_asc" @if(request('orden') === 'fecha_asc') selected @endif>Fecha registro (antiguos)</option>
                <option value="estado_desc" @if(request('orden') === 'estado_desc' || request('orden') === 'estado') selected @endif>Estado (Activos primero)</option>
                <option value="estado_asc" @if(request('orden') === 'estado_asc') selected @endif>Estado (Inactivos primero)</option>
                <option value="id_desc" @if(request('orden') === 'id_desc') selected @endif>ID (mayor a menor)</option>
                <option value="id_asc" @if(request('orden') === 'id_asc') selected @endif>ID (menor a mayor)</option>
            </select>
        </div>
        <div class="col-12 col-lg-3 d-flex align-items-center flex-nowrap" style="gap: 8px;">
            <button class="btn btn-primary flex-fill m-0" type="submit" data-toggle="tooltip" data-placement="top" title="Buscar trabajadores">
                <i class="fas fa-search"></i> Buscar
            </button>
            <a href="{{ route('trabajadores.index') }}" class="btn btn-secondary flex-fill m-0" data-toggle="tooltip" data-placement="top" title="Limpiar filtros y mostrar todos">
                <i class="fas fa-times"></i> Limpiar
            </a>
        </div>
    </div>
</form>
