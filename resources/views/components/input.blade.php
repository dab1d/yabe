{{-- Campo de form com label e erro: <x-input name="email" label="E-mail" type="email" required /> --}}
@props(['name', 'label', 'type' => 'text', 'value' => null])

<label for="{{ $name }}">{{ $label }}</label>
<input
    id="{{ $name }}"
    name="{{ $name }}"
    type="{{ $type }}"
    @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
    @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
    {{ $attributes }}
>
@error($name)
    <span id="{{ $name }}-error" class="error" role="alert">{{ $message }}</span>
@enderror
