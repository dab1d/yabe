@props(['label' => 'this field', 'contentId' => null])

<details {{ $attributes->merge(['class' => 'group relative inline-block align-middle']) }}>
    <summary
        aria-label="Help: {{ $label }}"
        class="inline-flex size-5 cursor-pointer list-none items-center justify-center rounded-full border border-neutral-400 text-xs font-semibold text-neutral-700 hover:bg-neutral-100 [&::-webkit-details-marker]:hidden"
    >
        <span aria-hidden="true">?</span>
    </summary>
    <div
        @if ($contentId) id="{{ $contentId }}" @endif
        role="note"
        class="absolute right-0 z-10 mt-1 w-64 rounded-md border border-neutral-200 bg-white p-3 text-left text-sm font-normal text-neutral-700 shadow-lg"
    >
        {{ $slot }}
    </div>
</details>
