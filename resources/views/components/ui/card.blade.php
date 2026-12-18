@props([
    'title' => null,
    'subtitle' => null,
    'padding' => 'default',
])

<div {{ $attributes->merge(['class' => 'ui-card']) }}>
    @if($title || $subtitle)
        <div class="ui-card__header">
            @if($title)<h3 class="ui-card__title">{{ $title }}</h3>@endif
            @if($subtitle)<p class="ui-card__subtitle text-secondary">{{ $subtitle }}</p>@endif
        </div>
    @endif
    <div class="ui-card__body ui-card__body--{{ $padding }}">
        {{ $slot }}
    </div>
</div>
