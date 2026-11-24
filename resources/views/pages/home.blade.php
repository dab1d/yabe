@extends('layouts.app')

@section('title', 'yabe² — Online Auctions')

@section('content')
<section class="mx-auto max-w-6xl px-4 py-10 text-center">
    <h1 class="text-5xl md:text-8xl">Yabe²</h1>
    <p class="mt-4 text-sm">Going once, going twice, yours.</p>

    <form method="GET" action="{{ route('home') }}" class="mt-8">
        <label for="q" class="sr-only">Search auctions</label>
        <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Search auctions…"
               class="w-full max-w-md border-b border-neutral-200 px-4 py-2">
        <button class="mx-4" type="submit">Search</button>
    </form>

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
                <p>No auctions found for “{{ $q }}”.</p>
            @else
                <p>No active auctions found.</p>
            @endif
        @endforelse
    </div>
</section>
@endsection
