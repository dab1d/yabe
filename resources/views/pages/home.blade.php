@extends('layouts.app')

@section('title', 'yabe² — Online Auctions')

@section('content')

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
        <button class="mx-4" type="submit">Search</button> <a href="{{ route('advanced-search') }}">Advanced</a>
        <x-contextual-help label="searching auctions" class="align-middle">
            <p>Search by keywords such as “watch” or “vinyl”. You can also type an exact auction title, or <code>#</code> followed by an auction ID (for example <code>#1</code>) to show that auction.</p>
        </x-contextual-help>
        @if ($q)
            <a href="{{ route('home') }}" class="text-sm text-neutral-600 underline hover:text-neutral-900">Clear search</a>
        @endif

        {{-- US27: invalid search terms or filters are ignored, and the user is told why --}}
        @if ($errors->any())
            <div class="mx-auto mt-4 max-w-md text-sm text-red-600" role="alert">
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
