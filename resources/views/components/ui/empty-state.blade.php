@props([
    'title' => 'Sin datos',
    'description' => 'No hay información para mostrar en este momento.',
])

<div class="ui-empty">
    <div class="ui-empty__icon">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="8" x2="12" y2="12"></line>
            <line x1="12" y1="16" x2="12.01" y2="16"></line>
        </svg>
    </div>
    <h4 class="ui-empty__title">{{ $title }}</h4>
    <p class="ui-empty__desc text-secondary">{{ $description }}</p>
    @if($slot->isNotEmpty())
        <div class="ui-empty__action">{{ $slot }}</div>
    @endif
</div>
