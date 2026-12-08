{{-- Label with optional contextual help: <x-label name="email" label="E-mail" :help="$help" /> --}}
@props(['name', 'label', 'help' => null])

@if ($help)
    <div class="flex items-center justify-between gap-2">
        <label for="{{ $name }}">{{ $label }}</label>
        <x-contextual-help :label="$label" :content-id="$name.'-help'">{{ $help }}</x-contextual-help>
    </div>
@else
    <label for="{{ $name }}">{{ $label }}</label>
@endif
