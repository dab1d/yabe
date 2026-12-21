{{-- Label with optional contextual help: <x-label name="email" label="E-mail" :help="$help" /> --}}
@props(['name', 'label', 'help' => null, 'for' => null])

@php($for ??= $name)

@if ($help)
    <div class="flex items-center justify-between gap-2">
        <label for="{{ $for }}">{{ $label }}</label>
        <x-contextual-help :label="$label" :content-id="$for.'-help'">{{ $help }}</x-contextual-help>
    </div>
@else
    <label for="{{ $for }}">{{ $label }}</label>
@endif
