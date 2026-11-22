@extends('layouts.app')

@section('title', 'yabe² — Online Auctions')

@section('content')
<section class="mx-auto max-w-6xl px-4 py-10 text-center">
    <h1 class="text-5xl md:text-8xl">Yabe²</h1>
    <p class="mt-4 text-sm">Going once, going twice, yours.</p>

    {{-- US37: keyword search (R201, public) --}}
    <form method="GET" action="{{ route('home') }}" role="search" class="mx-auto mt-8 flex max-w-xl flex-wrap items-center justify-center gap-2">
        <label for="q" class="sr-only">Search auctions</label>
        <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Search auctions…" maxlength="255"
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

    <div class="mt-10 flex flex-wrap justify-center gap-10">
        @forelse ($auctions as $a)
            <x-auction-card
                :id="$a->id"
                :title="$a->title"
                :price="$a->start_price . '€'"
                :ends="\Carbon\Carbon::parse($a->end_date)->diffForHumans()"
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
