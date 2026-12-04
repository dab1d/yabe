@extends('layouts.app')

@section('title', 'yabe² — Online Auctions')

@section('content')

    {{-- Category marquee: 4 copies so half the track is always wider than the screen; the track slides -50% and loops.
         Copies 2-4 are aria-hidden/untabbable so screen readers and the keyboard see each category once. --}}
    <nav aria-label="Categories" class="marquee overflow-hidden py-4">
        <div class="marquee-track flex w-max">
            @foreach ([false, true, true, true] as $isCopy)
                @foreach($categories as $category)
                    {{-- Pastel accents, same rotation as the auction tiles; mr-7 (not gap) keeps the two halves equal --}}
                    <a href="{{route('login')}}" @if ($isCopy) aria-hidden="true" tabindex="-1" @endif
                       @class(['mr-7 shrink-0 rounded-md px-4 py-2 text-neutral-900 hover:underline', ['bg-accent-1/40', 'bg-accent-2/40', 'bg-accent-3/40'][$loop->index % 3]])>
                        {{ $category->name }}
                    </a>
                @endforeach
            @endforeach
        </div>
    </nav>

    <section class="mx-auto max-w-6xl px-4 py-10 text-center">
    <h1 class="text-5xl md:text-8xl">
        <span class="text-accent-1-strong">Y</span>
        <span class="text-accent-2-strong">a</span>
        <span class="text-accent-3-strong">b</span>
        <span class="text-accent-2-strong">e</span>
        <span class="text-accent-1-strong">²</span>
    </h1>
    <p class="mt-4 text-sm">Going once, going twice, yours.</p>

    {{-- US37 + US13: keyword search and search by exact identifier (R201, public) --}}
    <form method="GET" action="{{ route('home') }}" role="search" class="mt-8">
        <label for="q" class="sr-only">Search auctions by keywords, exact title or reference code</label>
        <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Search by keywords, exact title, or #ID…" maxlength="255"
               class="w-full max-w-md border-b border-neutral-200 px-4 py-2">
        <button class="mx-4" type="submit">Search</button>
        @if ($q)
            <a href="{{ route('home') }}" class="text-sm text-neutral-600 underline hover:text-neutral-900">Clear search</a>
        @endif
    </form>

    @if ($q && $auctions->isNotEmpty())
        <p class="mt-6 text-sm text-neutral-600" role="status">
            {{ $auctions->count() }} {{ Str::plural('result', $auctions->count()) }} for “{{ $q }}”
        </p>
    @endif

    {{-- US13: highlight the exact match (reference code, exact title or item name) --}}
    @if ($exactMatch)
        <div class="mx-auto mt-6 flex max-w-xl flex-wrap items-center justify-center gap-3 rounded-2xl border border-neutral-900 px-4 py-3 text-sm">
            <span>{{ $exactMatch->title }}</span>
            <a href="{{ route('auctions.show', $exactMatch->id) }}" class="font-semibold underline hover:text-neutral-600">Open auction →</a>
        </div>
    @endif

    <div id="auctions" class="mt-10 flex flex-wrap justify-center gap-10">
        @forelse ($auctions as $a)
            <x-auction-card
                :id="$a->id"
                :title="$a->title"
                :price="$a->start_price . '€'"
                :ends="\Carbon\Carbon::parse($a->end_date)->diffForHumans()"
                :exact="(bool) $a->exact_match"
            />
        @empty
            @if ($q)
                <p role="status">No auctions found for “{{ $q }}”.</p>
            @else
                <p>No active auctions found.</p>
            @endif
        @endforelse
    </div>
</section>
@endsection
