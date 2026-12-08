@extends('layouts.app')

@section('title', 'yabe² — Online Auctions')

@section('content')

    {{-- Category marquee: 4 copies so half the track is always wider than the screen; the track slides -50% and loops.
         Copies 2-4 are aria-hidden/untabbable so screen readers and the keyboard see each category once. --}}
    <nav aria-label="Categories" class="marquee overflow-hidden py-4">
        <div class="marquee-track flex w-max">
            @foreach ([false, true, true, true] as $isCopy)
                @foreach($categories as $category)
                    {{-- mr-7, not gap: keeps the two halves equal so the loop doesn't jump --}}
                    <a href="{{ route('home', ['category' => $category->id]) }}#auctions" @if ($isCopy) aria-hidden="true" tabindex="-1" @endif
                       @class(['mr-7 shrink-0 rounded-md px-4 py-2 text-neutral-900 hover:underline', ['bg-accent-1/40', 'bg-accent-2/40', 'bg-accent-3/40'][$loop->index % 3]])>
                        {{ $category->name }}
                    </a>
                @endforeach
            @endforeach
        </div>
    </nav>

    <section class="mx-auto max-w-6xl px-4 py-10 text-center">
    <h1 class="text-5xl md:text-8xl">
        <span class="text-accent-1">Y</span>
        <span class="text-accent-2">a</span>
        <span class="text-accent-3">b</span>
        <span class="text-accent-2">e</span>
        <span class="text-accent-1">²</span>
    </h1>
    <p class="mt-4 text-sm">Going once, going twice, yours.</p>

    {{-- US37 + US13: keyword search and search by exact identifier (R201, public) --}}
    <form method="GET" action="{{ route('home') }}" role="search" class="mt-8">
        <label for="q" class="sr-only">Search auctions by keywords, exact title or reference code</label>
        <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Search by keywords, exact title, or #ID…" maxlength="255"
               class="w-full max-w-md border-b border-neutral-200 px-4 py-2">
        <button class="mx-4" type="submit">Search</button>
        <x-contextual-help label="searching auctions" class="align-middle">
            <p>Search by keywords such as “watch” or “vinyl”. You can also type an exact auction title, or <code>#</code> followed by an auction ID (for example <code>#1</code>) to open that auction directly.</p>
        </x-contextual-help>
        @if ($q)
            <a href="{{ route('home') }}" class="text-sm text-neutral-600 underline hover:text-neutral-900">Clear search</a>
        @endif

        {{-- US16: filters combine with the search (same GET form) --}}
        <fieldset class="mx-auto mt-6 flex max-w-3xl flex-wrap items-end justify-center gap-4 text-sm">
            <legend class="sr-only">Filter auctions</legend>

            <label class="flex flex-col gap-1">
                Category
                <select name="category" class="rounded border border-neutral-300 px-3 py-2">
                    <option value="">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(($filters['category'] ?? null) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>

            <label class="flex flex-col gap-1">
                Min price (€)
                <input type="number" name="min_price" min="0" step="0.01" value="{{ $filters['min_price'] ?? '' }}"
                       class="w-28 rounded border border-neutral-300 px-3 py-2">
            </label>

            <label class="flex flex-col gap-1">
                Max price (€)
                <input type="number" name="max_price" min="0" step="0.01" value="{{ $filters['max_price'] ?? '' }}"
                       class="w-28 rounded border border-neutral-300 px-3 py-2">
            </label>

            <label class="flex flex-col gap-1">
                Status
                <select name="status" class="rounded border border-neutral-300 px-3 py-2">
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? 'active') === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
            </label>

            <button type="submit" class="btn">Apply filters</button>
            <a href="{{ route('home', ['q' => $q]) }}" class="text-neutral-600 underline hover:text-neutral-900">Clear filters</a>
        </fieldset>

        @if ($errors->any())
            <ul class="mt-4 text-sm text-red-600" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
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
                :price="number_format($a->currentPrice(), 2) . '€'"
                :ends="\Carbon\Carbon::parse($a->end_date)->diffForHumans()"
                :exact="(bool) $a->exact_match"
            />
        @empty
            @if ($q)
                <p role="status">No auctions found for “{{ $q }}”.</p>
            @elseif (array_filter($filters))
                <p role="status">No auctions match the selected filters.</p>
            @else
                <p>No active auctions found.</p>
            @endif
        @endforelse
    </div>
</section>
@endsection
