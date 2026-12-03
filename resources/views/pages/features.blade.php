@extends('layouts.app')

@section('title', 'yabe² — Main Features')

@section('content')
<article class="mx-auto max-w-3xl px-4 py-10">
    <h1 class="text-center text-3xl md:text-5xl">Main Features</h1>
    <p class="mt-4 text-center text-sm">Discover what you can do with yabe².</p>

    <ul class="mt-10 grid gap-8">
        <li>
            <h2 class="text-xl">Browse and search auctions</h2>
            <p class="mt-2">
                Explore active listings, search by keywords, or find an auction by its reference code.
            </p>
        </li>
        <li>
            <h2 class="text-xl">Follow bidding transparently</h2>
            <p class="mt-2">
                View auction details, the current bid, and the chronological bidding history.
            </p>
        </li>
        <li>
            <h2 class="text-xl">Create and manage listings</h2>
            <p class="mt-2">
                Registered members can describe an item, choose its category and condition, and set
                auction dates and prices.
            </p>
        </li>
        <li>
            <h2 class="text-xl">Build your seller profile</h2>
            <p class="mt-2">
                View seller reputation, reviews, and sales history on member profiles.
            </p>
        </li>
    </ul>
</article>
@endsection
