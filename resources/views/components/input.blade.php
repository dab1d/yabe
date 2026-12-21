{{-- Campo de form com label e erro: <x-input name="email" label="E-mail" type="email" required /> --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'help' => null])

@php
    $describedBy = collect([
        $attributes->get('aria-describedby'),
        $hint ? "{$name}-hint" : null,
        $help ? "{$name}-help" : null,
        $errors->has($name) ? "{$name}-error" : null,
    ])->filter()->unique()->implode(' ');
@endphp

<x-label :name="$name" :label="$label" :help="$help" />
<input
    id="{{ $name }}"
    name="{{ $name }}"
    type="{{ $type }}"
    @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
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
