@props([
    'status' => 'neutral', // ok/verde, warn/amarillo, danger/rojo, neutral
])

@php
$map = [
    'ok' => 'ui-badge--success',
    'success' => 'ui-badge--success',
    'verde' => 'ui-badge--success',
    'warn' => 'ui-badge--warning',
    'warning' => 'ui-badge--warning',
    'amarillo' => 'ui-badge--warning',
    'danger' => 'ui-badge--danger',
    'rojo' => 'ui-badge--danger',
    'neutral' => 'ui-badge--neutral',
];
$cls = $map[$status] ?? $map['neutral'];
@endphp

<span {{ $attributes->merge(['class' => 'ui-badge '.$cls]) }}>{{ $slot }}</span>
