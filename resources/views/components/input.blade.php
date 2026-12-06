{{-- Campo de form com label e erro: <x-input name="email" label="E-mail" type="email" required /> --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null])

@php
    $describedBy = collect([
        $attributes->get('aria-describedby'),
        $hint ? "{$name}-hint" : null,
        $errors->has($name) ? "{$name}-error" : null,
    ])->filter()->unique()->implode(' ');
@endphp

<label for="{{ $name }}">{{ $label }}</label>
<input
    id="{{ $name }}"
    name="{{ $name }}"
    type="{{ $type }}"
    @if (!in_array($type, ['password', 'file'])) value="{{ old($name, $value) }}" @endif
    @if ($errors->has($name)) aria-invalid="true" @endif
    @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
    {{ $attributes->except('aria-describedby') }}
>
@if ($hint)
    <span id="{{ $name }}-hint" class="text-sm text-neutral-600">{{ $hint }}</span>
@endif
@error($name)
    <span id="{{ $name }}-error" class="error" role="alert">{{ $message }}</span>
@enderror
