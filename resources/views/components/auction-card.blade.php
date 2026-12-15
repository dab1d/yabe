{{-- Cartão de leilão reutilizável: <x-auction-card title="..." price="..." ends="..." color="bg-..." /> --}}
@props(['title', 'price', 'ends', 'id', 'color' => null, 'exact' => false, 'image' => null])

<a href="{{ route('auctions.show', $id) }}">
    <article class="flex flex-col items-center gap-2">
        <x-auction-tile :id="$id" :title="$title" :color="$color" :image="$image" class="size-40" />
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
