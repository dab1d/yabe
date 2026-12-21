@extends('layouts.app')

@section('title', 'yabe² — Advanced Search')

@section('content')

    <section class="mx-auto max-w-6xl px-4 py-10 text-center">
        <h1 class="text-4xl md:text-5xl">Advanced Search</h1>
        <p class="mt-2 text-sm text-neutral-600">Combine keywords with the category, condition, price and status filters.</p>
        <div class="mt-2 flex justify-center">
            <x-contextual-help label="advanced search filters">
                <p>All selected filters must match, so leaving a field empty ignores it. Price filters use the current bid, or the starting price when an auction has no bids yet. Results only show active auctions unless you choose another status.</p>
            </x-contextual-help>
        </div>

        {{-- US37 + US13: keyword search and search by exact identifier (R201, public) --}}
        <form method="GET" action="{{ route('advanced-search') }}" role="search" class="mt-8">
            <label for="q" class="sr-only">Search auctions by keywords, exact title or reference code</label>
            <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Search by keywords, exact title, or #ID…" maxlength="255"
                   class="w-full max-w-md border-b border-neutral-200 px-4 py-2">
            <button class="mx-4" type="submit">Search</button>
            @if ($q)
                <a href="{{ route('advanced-search') }}" class="text-sm text-neutral-600 underline hover:text-neutral-900">Clear search</a>
            @endif

            {{-- US15 + US16: filters combine with the search (same GET form) --}}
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
                    Condition
                    <select name="condition" class="rounded border border-neutral-300 px-3 py-2">
                        <option value="">Any condition</option>
                        @foreach ($conditions as $condition)
                            <option value="{{ $condition }}" @selected(($filters['condition'] ?? null) === $condition)>{{ ucfirst($condition) }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="flex flex-col gap-1">
                    Min price (€)
                    <input type="number" name="min_price" min="0" step="0.01" value="{{ $filters['min_price'] ?? '' }}" placeholder="e.g. 10.00"
                           class="w-28 rounded border border-neutral-300 px-3 py-2">
                </label>

                <label class="flex flex-col gap-1">
                    Max price (€)
                    <input type="number" name="max_price" min="0" step="0.01" value="{{ $filters['max_price'] ?? '' }}" placeholder="e.g. 100.00"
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
                <a href="{{ route('advanced-search') }}" class="text-neutral-600 underline hover:text-neutral-900">Clear filters</a>
            </fieldset>

            @if ($errors->any())
                <div class="mt-4 text-sm text-red-600" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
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
                <x-auction-card :auction="$a" :exact="(bool) $a->exact_match" />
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
