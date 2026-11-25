@extends('layouts.app')

@section('title', 'yabe² — Online Auctions')

@section('content')

    {{-- Same palette as x-auction-card, so each category keeps its color --}}
    @php($palette = ['bg-amber-300', 'bg-sky-300', 'bg-pink-200'])

    <div class="flex flex-wrap justify-evenly gap-7 px-6 py-4">
        @foreach($categories as $category)
            <a href="{{route('login')}}" class="rounded px-4 py-2 hover:opacity-80 {{ $palette[$category->id % count($palette)] }}">
                {{ $category->name }}
            </a>
        @endforeach
    </div>

    <section class="mx-auto max-w-6xl px-4 py-10 text-center">
    <h1 class="text-5xl md:text-8xl">
        <span class="text-sky-300">Y</span>
        <span class="text-pink-200">a</span>
        <span class="text-amber-300">b</span>
        <span class="text-pink-200">e</span>
        <span class="text-sky-300">²</span>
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
