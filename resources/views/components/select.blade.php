{{-- Select com label e erro: <x-select name="condition" label="Condition" :options="['new' => 'New']" required /> --}}
@props(['name', 'label', 'options', 'value' => null, 'help' => null])

@php
    $describedBy = collect([
        $attributes->get('aria-describedby'),
        $help ? "{$name}-help" : null,
        $errors->has($name) ? "{$name}-error" : null,
    ])->filter()->unique()->implode(' ');
@endphp

<x-label :name="$name" :label="$label" :help="$help" />
<select
    id="{{ $name }}"
    name="{{ $name }}"
    @if ($errors->has($name)) aria-invalid="true" @endif
    @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
    {{ $attributes->except('aria-describedby') }}
>
    <option value="" disabled @selected(old($name, $value) === null)>Choose…</option>
    @foreach ($options as $key => $text)
        <option value="{{ $key }}" @selected(old($name, $value) == $key)>{{ $text }}</option>
    @endforeach
</select>
@error($name)
    <span id="{{ $name }}-error" class="error" role="alert">{{ $message }}</span>
@enderror
