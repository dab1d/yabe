{{-- Campo de form com label e erro: <x-input name="email" label="E-mail" type="email" required /> --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'help' => null, 'id' => null])

@php
    // id defaults to the name; pass one when two forms on a page share a field name
    $id ??= $name;
    $describedBy = collect([
        $attributes->get('aria-describedby'),
        $hint ? "{$id}-hint" : null,
        $help ? "{$id}-help" : null,
        $errors->has($name) ? "{$id}-error" : null,
    ])->filter()->unique()->implode(' ');
@endphp

<x-label :name="$name" :for="$id" :label="$label" :help="$help" />
<input
    id="{{ $id }}"
    name="{{ $name }}"
    type="{{ $type }}"
    @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
    @if ($errors->has($name)) aria-invalid="true" @endif
    @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
    {{ $attributes->except('aria-describedby') }}
>
@if ($hint)
    <span id="{{ $id }}-hint" class="text-sm text-neutral-600">{{ $hint }}</span>
@endif
@error($name)
    <span id="{{ $id }}-error" class="error" role="alert">{{ $message }}</span>
@enderror
