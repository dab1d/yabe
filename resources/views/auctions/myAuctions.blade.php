@extends('layouts.app')

@section('title', 'My auctions')

@section('content')
<section class="mx-auto max-w-4xl px-4 py-10">
    <h1 class="text-3xl">My auctions</h1>
    @forelse ($auctions as $auction)
        <article class="border-b py-4">
            <h2 class="text-lg">
                <a href="{{ route('auctions.show', $auction) }}">{{ $auction->title }}</a>
            </h2>
            <p class="text-sm">Status: {{ $auction->status }}</p>
        </article>
    @empty
        <p>You have not created any auctions yet.</p>
    @endforelse
</section>
@endsection