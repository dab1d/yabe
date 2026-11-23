{{-- Select com label e erro: <x-select name="condition" label="Condition" :options="['new' => 'New']" required /> --}}
@props(['name', 'label', 'options'])

<label for="{{ $name }}">{{ $label }}</label>
<select
    id="{{ $name }}"
    name="{{ $name }}"
    @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
    {{ $attributes }}
>
    <option value="" disabled @selected(old($name) === null)>Choose…</option>
    @foreach ($options as $value => $text)
        <option value="{{ $value }}" @selected(old($name) == $value)>{{ $text }}</option>
    @endforeach
</select>
@error($name)
    <span id="{{ $name }}-error" class="error" role="alert">{{ $message }}</span>
@enderror
