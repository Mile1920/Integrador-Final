@props([
    'label' => null,
    'name' => null,
    'type' => 'text',
    'error' => null,
    'required' => false,
])

<div class="ui-field">
    @if($label)
        <label class="ui-field__label" for="{{ $name }}">{{ $label }}@if($required)<span class="ui-field__required">*</span>@endif</label>
    @endif
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $name }}" {{ $required ? 'required' : '' }} {{ $attributes->merge(['class' => 'ui-field__input'.($error ? ' ui-field__input--error' : '')]) }}>
    @if($error)
        <span class="ui-field__error">{{ $error }}</span>
    @endif
</div>
