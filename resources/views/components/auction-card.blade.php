{{-- Cartão de leilão reutilizável: <x-auction-card title="..." price="..." ends="..." color="bg-..." /> --}}
@props(['title', 'price', 'ends', 'id' => 0, 'color' => null])
@php
    $palette = ['bg-amber-300', 'bg-sky-300', 'bg-pink-200'];
    $color ??= $palette[$id % count($palette)];
@endphp

<a href="{{ route('auctions.show', $id) }}" class="flex flex-col items-center gap-2">
    <article>
        <div class="size-40 rounded-3xl {{ $color }}"></div>
        <h3 class="text-sm">{{ $title }}</h3>
        <p class="text-xs text-neutral-600">{{ $price }} · {{ $ends }}</p>
    </article>
</a>
