{{-- Textarea com label e erro: <x-textarea name="description" label="Description" required /> --}}
@props(['name', 'label', 'value' => null, 'help' => null])

@php
    $describedBy = collect([
        $attributes->get('aria-describedby'),
        $help ? "{$name}-help" : null,
        $errors->has($name) ? "{$name}-error" : null,
    ])->filter()->unique()->implode(' ');
@endphp

<x-label :name="$name" :label="$label" :help="$help" />
<textarea
    id="{{ $name }}"
    name="{{ $name }}"
    @if ($errors->has($name)) aria-invalid="true" @endif
    @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
    {{ $attributes->except('aria-describedby') }}
>{{ old($name, $value) }}</textarea>

@error($name)
    <span id="{{ $name }}-error" class="error" role="alert">{{ $message }}</span>
@enderror
