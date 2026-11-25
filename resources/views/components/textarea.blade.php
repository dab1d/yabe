{{-- Textarea com label e erro: <x-textarea name="description" label="Description" required /> --}}
@props(['name', 'label', 'value' => null])

<label for="{{ $name }}">{{ $label }}</label>
    <textarea
        id="{{ $name }}"
        name="{{ $name }}"
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes }}
    >{{ old($name, $value) }}</textarea>

@error($name)
    <span id="{{ $name }}-error" class="error" role="alert">{{ $message }}</span>
@enderror
