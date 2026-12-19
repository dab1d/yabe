{{-- Cartão de leilão reutilizável: <x-auction-card :auction="$auction" /> --}}
@props(['auction', 'color' => null, 'exact' => false])

<a href="{{ route('auctions.show', $auction->id) }}">
    <article class="flex flex-col items-center gap-2">
        <x-auction-tile :id="$auction->id" :title="$auction->title" :color="$color" :image="$auction->coverImageUrl()" class="size-40" />
        <h3 class="text-sm">{{ $auction->title }}</h3>
        <p class="text-xs text-neutral-600">{{ number_format($auction->currentPrice(), 2) }}€ · {{ $auction->end_date->diffForHumans() }}</p>
        {{-- US13: reference code that can be searched directly --}}
        <p class="text-xs text-neutral-500">
            #{{ $auction->id }}
            @if ($exact)
                · <span class="font-semibold text-neutral-900">Exact match</span>
            @endif
        </p>
    </article>
</a>
