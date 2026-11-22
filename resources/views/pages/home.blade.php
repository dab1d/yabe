@extends('layouts.app')

@section('title', 'yabe² — Online Auctions')

@section('content')
<section class="mx-auto max-w-6xl px-4 py-10 text-center">
    <h1 class="text-5xl md:text-8xl">Yabe²</h1>
    <p class="mt-4 text-sm">Going once, going twice, yours.</p>

    {{-- US37 + US13: keyword search and search by exact identifier (R201, public) --}}
    <form method="GET" action="{{ route('home') }}" role="search" class="mx-auto mt-8 flex max-w-xl flex-wrap items-center justify-center gap-2">
        <label for="q" class="sr-only">Search auctions by keywords, exact title or reference code</label>
        <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Search by keywords, exact title, or #ID…" maxlength="255"
               class="min-w-0 flex-1 rounded-full border border-neutral-300 px-4 py-2 text-sm focus:border-neutral-800 focus:outline-none">
        <button type="submit" class="rounded-full bg-neutral-900 px-5 py-2 text-sm text-white hover:bg-neutral-700">Search</button>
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
            <span class="rounded-full bg-neutral-900 px-2 py-0.5 text-xs text-white">Exact match</span>
            <span>{{ $exactMatch->title }} <span class="text-neutral-500">#{{ $exactMatch->id }}</span></span>
            <a href="{{ route('auctions.show', $exactMatch->id) }}" class="font-semibold underline hover:text-neutral-600">Open auction →</a>
        </div>
    @endif

    <div class="mt-10 flex flex-wrap justify-center gap-10">
        @forelse ($auctions as $a)
            <div class="flex flex-col items-center gap-1">
                <x-auction-card
                    :id="$a->id"
                    :title="$a->title"
                    :price="$a->start_price . '€'"
                    :ends="\Carbon\Carbon::parse($a->end_date)->diffForHumans()"
                />
                {{-- US13: reference code that can be searched directly --}}
                <p class="text-xs text-neutral-500">
                    #{{ $a->id }}
                    @if ($a->exact_match)
                        · <span class="font-semibold text-neutral-900">Exact match</span>
                    @endif
                </p>
            </div>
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
