@extends('layouts.app')
@section('title','Mis Reportes')

@section('content')
<div class="card">
    <div class="card-header card-header-primary">
        <h4 class="card-title">Mis Reportes</h4>
        <p class="card-category">Historial de ingresos/salidas y reportes que hayas enviado</p>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('mi.reportes') }}" class="row mb-4" style="row-gap: 12px;">
            <div class="col-12 col-sm-6 col-lg-2">
                <label class="form-label">Desde</label>
                <input type="date" name="date_from" value="{{ $dateFrom ?? request('date_from') }}" class="form-control">
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <label class="form-label">Hasta</label>
                <input type="date" name="date_to" value="{{ $dateTo ?? request('date_to') }}" class="form-control">
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label class="form-label">Área</label>
                <select name="area_id" class="form-control">
                    <option value="">Todas</option>
                    @foreach($areas ?? [] as $a)
                        <option value="{{ $a->id }}" {{ (request('area_id') == $a->id) ? 'selected' : '' }}>{{ $a->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label class="form-label">Tipo</label>
                <select name="type" class="form-control">
                    <option value="all" {{ (request('type','all')=='all')? 'selected':'' }}>Todos</option>
                    <option value="ingresos" {{ (request('type')=='ingresos')? 'selected':'' }}>Ingresos/Salidas</option>
                    <option value="incidentes" {{ (request('type')=='incidentes')? 'selected':'' }}>Incidentes</option>
                </select>
            </div>
            <div class="col-12 col-sm-6 col-lg-2">
                <label class="form-label">Gravedad</label>
                <select name="gravedad" class="form-control">
                    <option value="">Todas</option>
                    <option value="baja" {{ (request('gravedad')=='baja')? 'selected':'' }}>Baja</option>
                    <option value="media" {{ (request('gravedad')=='media')? 'selected':'' }}>Media</option>
                    <option value="alta" {{ (request('gravedad')=='alta')? 'selected':'' }}>Alta</option>
                    <option value="critica" {{ (request('gravedad')=='critica')? 'selected':'' }}>Crítica</option>
                </select>
            </div>
            <div class="col-12 d-flex flex-wrap align-items-center mt-1" style="gap: 8px;">
                <button class="btn btn-primary m-0"><i class="fas fa-search"></i> Filtrar</button>
                <a href="{{ route('mi.reportes') }}" class="btn btn-secondary m-0"><i class="fas fa-times"></i> Limpiar</a>
                <a href="{{ route('mi.reportes', array_merge(request()->except('page','ingresos_page','incidentes_page'), ['export'=>'pdf'])) }}" class="btn btn-outline-secondary m-0"><i class="fas fa-file-pdf"></i> Exportar PDF</a>
                <a href="{{ route('mi.reportes', array_merge(request()->except('page','ingresos_page','incidentes_page'), ['export'=>'pdf','only'=>'ingresos'])) }}" class="btn btn-outline-success m-0"><i class="fas fa-file-pdf"></i> Exportar Ingresos (PDF)</a>
                <a href="{{ route('mi.reportes', array_merge(request()->except('page','ingresos_page','incidentes_page'), ['export'=>'pdf','only'=>'incidentes'])) }}" class="btn btn-outline-danger m-0"><i class="fas fa-file-pdf"></i> Exportar Incidentes (PDF)</a>
            </div>
        </form>

        @php
            $ingSortOptions = [
                'registrado_en' => 'Fecha',
                'tipo' => 'Tipo',
            ];
            $incSortOptions = [
                'created_at' => 'Fecha',
                'gravedad' => 'Gravedad',
            ];
        @endphp

        <h5>Ingresos / Salidas</h5>
        <x-table-toolbar
            :paginator="$ingresos"
            :sort-options="$ingSortOptions"
            :current-sort="$ingSort['key']"
            :current-dir="$ingSort['dir']"
            default-sort="registrado_en"
            default-dir="desc"
            per-page-param="ing_per_page"
            page-param="ingresos_page"
            sort-param="ing_sort"
            dir-param="ing_dir"
            label="registros de ingreso"
        />
        @if($ingresos->count())
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <x-sortable-th column="registrado_en" label="Fecha" :current-sort="$ingSort['key']" :current-dir="$ingSort['dir']" sort-param="ing_sort" dir-param="ing_dir" page-param="ingresos_page" />
                            <x-sortable-th column="tipo" label="Tipo" :current-sort="$ingSort['key']" :current-dir="$ingSort['dir']" sort-param="ing_sort" dir-param="ing_dir" page-param="ingresos_page" />
                            <th>Área</th>
                            <th>Subnivel</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ingresos as $i)
                            <tr>
                                <td>{{ optional($i->registrado_en)->format('Y-m-d H:i') ?? $i->created_at->format('Y-m-d H:i') }}</td>
                                <td>{{ ucfirst($i->tipo) }}</td>
                                <td>{{ $i->area->nombre ?? '-' }}</td>
                                <td>{{ $i->area->nivel ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-table-pagination :paginator="$ingresos" label="registros de ingreso" />
        @else
            <p class="text-muted">No se encontraron registros de ingreso/salida.</p>
        @endif

        <hr>
        <h5>Incidentes reportados</h5>
        <x-table-toolbar
            :paginator="$incidentes"
            :sort-options="$incSortOptions"
            :current-sort="$incSort['key']"
            :current-dir="$incSort['dir']"
            default-sort="created_at"
            default-dir="desc"
            per-page-param="inc_per_page"
            page-param="incidentes_page"
            sort-param="inc_sort"
            dir-param="inc_dir"
            label="incidentes"
        />
        @if($incidentes->count())
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <x-sortable-th column="created_at" label="Fecha" :current-sort="$incSort['key']" :current-dir="$incSort['dir']" sort-param="inc_sort" dir-param="inc_dir" page-param="incidentes_page" />
                            <th>Área</th>
                            <x-sortable-th column="gravedad" label="Gravedad" :current-sort="$incSort['key']" :current-dir="$incSort['dir']" sort-param="inc_sort" dir-param="inc_dir" page-param="incidentes_page" />
                            <th>Descripción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($incidentes as $inc)
                            <tr>
                                <td>{{ optional($inc->fecha_reporte ?? $inc->created_at)->format('Y-m-d H:i') ?? '-' }}</td>
                                <td>{{ $inc->area->nombre ?? '-' }}</td>
                                <td>{{ ucfirst($inc->gravedad) }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($inc->descripcion, 120) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-table-pagination :paginator="$incidentes" label="incidentes" />
        @else
            <p class="text-muted">No has reportado incidentes todavía.</p>
        @endif
    </div>
</div>
@endsection
