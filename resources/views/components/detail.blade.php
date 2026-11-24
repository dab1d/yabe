{{-- One label/value line inside a <dl>: <x-detail label="Status">Active</x-detail> --}}
@props(['label'])

<div>
    <dt class="inline font-semibold">{{ $label }}:</dt>
    <dd class="inline">{{ $slot }}</dd>
</div>
