{{-- Cartão de leilão reutilizável: <x-auction-card title="..." price="..." ends="..." color="bg-..." /> --}}
@props(['title', 'price', 'ends', 'color' => 'bg-amber-300'])

<article {{ $attributes->merge(['class' => 'flex flex-col items-center gap-2 transition-transform duration-300 hover:rotate-0 hover:scale-105']) }}>
    <div class="size-40 rounded-3xl {{ $color }}"></div>
    <h3 class="text-sm">{{ $title }}</h3>
    <p class="text-xs text-neutral-600">{{ $price }} · {{ $ends }}</p>
</article>
