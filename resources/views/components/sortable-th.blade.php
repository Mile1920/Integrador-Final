@props([
    'column' => '',
    'label',
    'currentSort' => '',
    'currentDir' => 'desc',
    'sortParam' => 'sort',
    'dirParam' => 'dir',
    'pageParam' => 'page',
    'ascKey' => null,
    'descKey' => null,
])

@php
    $usesPairKeys = ($ascKey !== null && $descKey !== null);
    if ($usesPairKeys) {
        $isAsc = ($currentSort === $ascKey);
        $isDesc = ($currentSort === $descKey);
        $isActive = $isAsc || $isDesc;
        $nextKey = $isAsc ? $descKey : $ascKey;
        $query = array_merge(request()->query(), [
            $sortParam => $nextKey,
            $pageParam => 1,
        ]);
        $activeDir = $isAsc ? 'asc' : ($isDesc ? 'desc' : null);
        $nextLabel = $isAsc ? 'Descendente' : 'Ascendente';
    } else {
        $isActive = ($currentSort === $column);
        $nextDir = ($isActive && $currentDir === 'asc') ? 'desc' : 'asc';
        $query = array_merge(request()->query(), [
            $sortParam => $column,
            $dirParam => $nextDir,
            $pageParam => 1,
        ]);
        $activeDir = $isActive ? $currentDir : null;
        $nextLabel = $nextDir === 'asc' ? 'Ascendente' : 'Descendente';
    }

    $url = request()->url() . '?' . http_build_query($query);
    $ariaSort = $activeDir === 'asc' ? 'ascending' : ($activeDir === 'desc' ? 'descending' : 'none');
@endphp

<th aria-sort="{{ $ariaSort }}">
    <a href="{{ $url }}"
       class="sort-link {{ $isActive ? 'is-active' : '' }}"
       title="Ordenar por {{ $label }} ({{ $nextLabel }})">
        <span>{{ $label }}</span>
        <span class="sort-icon" aria-hidden="true">
            @if($activeDir === 'asc')
                &#9650;
            @elseif($activeDir === 'desc')
                &#9660;
            @else
                &#8645;
            @endif
        </span>
    </a>
</th>
