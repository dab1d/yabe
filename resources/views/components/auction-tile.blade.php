{{-- Auction cover: first item image, or a colored square with the title's initial: <x-auction-tile :id="..." :title="..." :image="..." class="size-40" /> --}}
@props(['id', 'title', 'color' => null, 'image' => null])

@if ($image)
    <img src="{{ $image }}" alt="{{ $title }}" {{ $attributes->class(['rounded-3xl object-cover']) }}>
@else
    @php
        $palette = ['bg-accent-3', 'bg-accent-1', 'bg-accent-2'];
        $color ??= $palette[$id % count($palette)];
    @endphp

    {{-- @container + 30cqw: the letter grows with the tile size --}}
    <div {{ $attributes->class(['@container rounded-3xl p-4', $color]) }}>
        <div class="flex size-full items-center justify-center rounded-2xl bg-white/40 font-serif text-[30cqw] select-none" aria-hidden="true">
            {{ mb_strtoupper(mb_substr($title, 0, 1)) }}
        </div>
    </div>
@endif
