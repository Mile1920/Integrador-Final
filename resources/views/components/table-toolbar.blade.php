@props([
    'paginator',
    'sortOptions' => [],
    'currentSort' => null,
    'currentDir' => 'desc',
    'defaultSort' => null,
    'defaultDir' => 'desc',
    'perPageParam' => 'per_page',
    'pageParam' => 'page',
    'sortParam' => 'sort',
    'dirParam' => 'dir',
    'resetUrl' => null,
    'label' => 'registros',
])

@php
    $allowedPerPage = \App\Support\TableQuery::ALLOWED_PER_PAGE;
    $currentPerPage = $paginator->perPage();
    $first = $paginator->firstItem() ?? 0;
    $last = $paginator->lastItem() ?? 0;
    $total = $paginator->total();

    $hiddenParams = \Illuminate\Support\Arr::except(request()->query(), [$perPageParam, $pageParam, $sortParam, $dirParam]);
    $isCustomSort = ($defaultSort !== null && $currentSort !== null && ($currentSort !== $defaultSort || $currentDir !== $defaultDir));
    $resetSortUrl = $resetUrl ?? request()->url() . (count(\Illuminate\Support\Arr::except(request()->query(), [$sortParam, $dirParam, $pageParam]))
        ? '?' . http_build_query(\Illuminate\Support\Arr::except(request()->query(), [$sortParam, $dirParam, $pageParam]))
        : '');
@endphp

<div class="table-toolbar" role="region" aria-label="Controles de tabla">
    <form method="GET" action="{{ request()->url() }}" class="d-flex flex-wrap align-items-center" style="gap: 12px;">
        @foreach($hiddenParams as $k => $v)
            @if(is_array($v))
                @foreach($v as $subK => $subV)
                    @if(!is_array($subV))
                        <input type="hidden" name="{{ $k }}[{{ $subK }}]" value="{{ $subV }}">
                    @endif
                @endforeach
            @elseif($v !== null && $v !== '')
                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
            @endif
        @endforeach

        <div class="d-flex align-items-center" style="gap: 8px;">
            <label for="{{ $perPageParam }}_select">Mostrar registros:</label>
            <select id="{{ $perPageParam }}_select" name="{{ $perPageParam }}" class="form-control form-control-sm" onchange="this.form.submit()" aria-label="Mostrar registros por página">
                @foreach($allowedPerPage as $opt)
                    <option value="{{ $opt }}" {{ (int) $currentPerPage === (int) $opt ? 'selected' : '' }}>{{ $opt }}</option>
                @endforeach
            </select>
        </div>

        @if(!empty($sortOptions))
            <div class="d-flex align-items-center" style="gap: 8px;">
                <label for="{{ $sortParam }}_select">Ordenar por:</label>
                <select id="{{ $sortParam }}_select" name="{{ $sortParam }}" class="form-control form-control-sm" onchange="this.form.submit()" aria-label="Criterio de ordenamiento">
                    @foreach($sortOptions as $optKey => $optLabel)
                        <option value="{{ $optKey }}" {{ $currentSort === $optKey ? 'selected' : '' }}>{{ $optLabel }}</option>
                    @endforeach
                </select>
                <select name="{{ $dirParam }}" class="form-control form-control-sm" onchange="this.form.submit()" aria-label="Dirección de ordenamiento">
                    <option value="asc" {{ $currentDir === 'asc' ? 'selected' : '' }}>Ascendente (A-Z / Antiguos)</option>
                    <option value="desc" {{ $currentDir === 'desc' ? 'selected' : '' }}>Descendente (Z-A / Recientes)</option>
                </select>
            </div>
        @endif

        @if($isCustomSort)
            <a href="{{ $resetSortUrl }}" class="btn btn-outline-secondary btn-sm m-0" title="Restablecer orden predeterminado">
                <i class="fas fa-undo"></i> Restablecer orden
            </a>
        @endif

        {{ $slot }}
    </form>

    <div class="small text-muted font-weight-bold" aria-live="polite">
        @if($total > 0)
            Mostrando <strong>{{ $first }}-{{ $last }}</strong> de <strong>{{ $total }}</strong> {{ $label }}
        @else
            Mostrando <strong>0</strong> de <strong>0</strong> {{ $label }}
        @endif
    </div>
</div>
