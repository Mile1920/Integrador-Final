@props([
    'title' => '',
    'value' => 0,
    'icon' => null,
    'trend' => null,
])

<div {{ $attributes->merge(['class' => 'ui-kpi']) }}>
    <div class="ui-kpi__header">
        <span class="ui-kpi__title">{{ $title }}</span>
        @if($icon)
            <span class="ui-kpi__icon">{{ $icon }}</span>
        @endif
    </div>
    <div class="ui-kpi__value">{{ $value }}</div>
    @if($trend)
        <div class="ui-kpi__trend text-secondary">{{ $trend }}</div>
    @endif
    <div class="ui-kpi__border"></div>
</div>
