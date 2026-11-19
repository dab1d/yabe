@extends('layouts.app')

@section('title', 'yabe² — Online Auctions')

@php
    // shortcut: auctions hardcoded, passar para HomeController@index quando houver BD.
    $auctions = [
        ['title' => 'Vintage Watch', 'price' => '250€', 'ends' => '10h left', 'color' => 'bg-amber-300'],
        ['title' => 'Antique Vase',  'price' => '120€', 'ends' => '2d left',  'color' => 'bg-pink-200'],
        ['title' => 'Retro Camera',  'price' => '80€',  'ends' => '5h left',  'color' => 'bg-sky-300'],
    ];
@endphp

@section('content')
<section class="mx-auto max-w-6xl px-4 py-10 text-center">
    <h1 class="text-5xl md:text-8xl">Yabe²</h1>
    <p class="mt-4 text-sm">Going once, going twice, yours.</p>

    <div class="mt-10 flex flex-wrap justify-center gap-10">
        @foreach ($auctions as $a)
            <x-auction-card :title="$a['title']" :price="$a['price']" :ends="$a['ends']" :color="$a['color']" />
        @endforeach
    </div>
</section>
@endsection
