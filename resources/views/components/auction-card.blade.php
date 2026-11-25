{{-- Cartão de leilão reutilizável: <x-auction-card title="..." price="..." ends="..." color="bg-..." /> --}}
@props(['title', 'price', 'ends', 'id', 'color' => null, 'exact' => false, 'image' => null])
@php
    $palette = ['bg-amber-300', 'bg-sky-300', 'bg-pink-200'];
    $color ??= $palette[$id % count($palette)];
@endphp

<a href="{{ route('auctions.show', $id) }}">
    <article class="flex flex-col items-center gap-2">
        <div class="size-40 rounded-3xl p-4 {{ $color }}">
            @if ($image && file_exists(public_path($image)))
                <img src="{{ asset($image) }}" alt="{{ $title }}" class="size-full rounded-2xl object-cover">
            @else
                <div class="flex size-full items-center justify-center rounded-2xl bg-white/40 font-serif text-5xl select-none" aria-hidden="true">
                    {{ mb_strtoupper(mb_substr($title, 0, 1)) }}
                </div>
            @endif
        </div>
        <h3 class="text-sm">{{ $title }}</h3>
        <p class="text-xs text-neutral-600">{{ $price }} · {{ $ends }}</p>
        {{-- US13: reference code that can be searched directly --}}
        <p class="text-xs text-neutral-500">
            #{{ $id }}
            @if ($exact)
                · <span class="font-semibold text-neutral-900">Exact match</span>
            @endif
        </p>
    </article>
</a>
