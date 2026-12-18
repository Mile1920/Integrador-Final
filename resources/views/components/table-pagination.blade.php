@props([
    'paginator',
    'label' => 'registros',
])

@php
    $first = $paginator->firstItem() ?? 0;
    $last = $paginator->lastItem() ?? 0;
    $total = $paginator->total();
@endphp

<div class="table-pagination-bar">
    <div class="small text-muted">
        @if($total > 0)
            Mostrando <strong>{{ $first }}-{{ $last }}</strong> de <strong>{{ $total }}</strong> {{ $label }}
            <span class="mx-1">|</span>
            Página <strong>{{ $paginator->currentPage() }}</strong> de <strong>{{ $paginator->lastPage() }}</strong>
        @else
            Mostrando <strong>0</strong> de <strong>0</strong> {{ $label }}
        @endif
    </div>

    @if($paginator->hasPages())
        <nav aria-label="Paginación de {{ $label }}">
            {{ $paginator->onEachSide(1)->links('vendor.pagination.bootstrap-4') }}
        </nav>
    @endif
</div>
