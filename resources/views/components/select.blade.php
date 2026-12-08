{{-- Select com label e erro: <x-select name="condition" label="Condition" :options="['new' => 'New']" required /> --}}
@props(['name', 'label', 'options', 'value' => null, 'help' => null])

<div class="flex items-center justify-between gap-2">
    <label for="{{ $name }}">{{ $label }}</label>
    @if ($help)
        <x-contextual-help :label="$label">{{ $help }}</x-contextual-help>
    @endif
</div>
<select
    id="{{ $name }}"
    name="{{ $name }}"
    @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
    {{ $attributes }}
>
    <option value="" disabled @selected(old($name, $value) === null)>Choose…</option>
    @foreach ($options as $key => $text)
        <option value="{{ $key }}" @selected(old($name, $value) == $key)>{{ $text }}</option>
    @endforeach
</select>
@error($name)
    <span id="{{ $name }}-error" class="error" role="alert">{{ $message }}</span>
@enderror
