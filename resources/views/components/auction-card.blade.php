{{-- Cartão de leilão reutilizável: <x-auction-card :auction="$auction" /> --}}
@props(['auction', 'color' => null, 'exact' => false])

{{-- US58: a draft has no public page yet, so its owner opens the edit page --}}
<a href="{{ route($auction->status === 'draft' ? 'auctions.edit' : 'auctions.show', $auction) }}">
    <article class="flex flex-col items-center gap-2">
        <x-auction-tile :id="$auction->id" :title="$auction->title" :color="$color" :image="$auction->coverImageUrl()" class="size-40" />
        {{-- h2: every list of cards sits right under the page h1 --}}
        <h2 class="text-sm">{{ $auction->title }}</h2>
        @if ($auction->status !== 'active')
            <span @class(['rounded-md px-2 py-1 text-xs font-medium uppercase tracking-wide', match ($auction->status) {
                'ended' => 'bg-accent-3/40',
                'stopped' => 'bg-accent-2/40',
                default => 'border border-neutral-300',
            }])>{{ ucfirst($auction->status) }}</span>
        @endif
        <p class="text-xs text-neutral-600">{{ number_format($auction->currentPrice(), 2) }}€@if ($timeLeft = $auction->timeLeftLabel()) · {{ $timeLeft }}@endif</p>
        {{-- US13: reference code that can be searched directly --}}
        <p class="text-xs text-neutral-500">
            #{{ $auction->id }}
            @if ($exact)
                · <span class="font-semibold text-neutral-900">Exact match</span>
            @endif
        </p>
    </article>
</a>
