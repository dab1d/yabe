@extends('layouts.app')

@section('title', $title)

@section('content')
<section class="mx-auto max-w-4xl px-4 py-10">
    <h1 class="text-3xl">{{ $title }}</h1>
    <div class="mt-10 flex flex-wrap justify-center gap-10">
        @forelse ($auctions as $auction)
            <x-auction-card
                :id="$auction->id"
                :title="$auction->title"
                :price="number_format($auction->currentPrice(), 2) . '€'"
                :ends="\Carbon\Carbon::parse($auction->end_date)->diffForHumans()"
                :image="$auction->item?->images->first()?->url()"
            />
        @empty
            <p>{{ $empty }}</p>
        @endforelse
    </div>
</section>
@endsection
