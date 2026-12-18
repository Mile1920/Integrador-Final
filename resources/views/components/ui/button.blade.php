@props([
    'variant' => 'primary', // primary, secondary, danger
    'type' => 'button',
    'size' => 'md',
    'disabled' => false,
    'loading' => false,
])

@php
$base = 'ui-btn';
$variants = [
    'primary' => 'ui-btn--primary',
    'secondary' => 'ui-btn--secondary',
    'danger' => 'ui-btn--danger',
];
$classes = $base.' '.$variants[$variant].' ui-btn--'.$size;
@endphp

<button type="{{ $type }}" {{ $disabled || $loading ? 'disabled' : '' }} {{ $attributes->merge(['class' => $classes]) }} aria-busy="{{ $loading ? 'true' : 'false' }}">
    @if($loading)
        <span class="ui-btn__spinner" aria-hidden="true"></span>
    @endif
    <span class="ui-btn__content">{{ $slot }}</span>
</button>
