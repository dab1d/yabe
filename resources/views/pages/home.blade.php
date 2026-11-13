@extends('layouts.app')

@section('title', 'yabe² — Online Auctions')

@php
    // shortcut: auctions hardcoded, passar para HomeController@index quando houver BD.
    // As classes ficam escritas por extenso para o Tailwind as encontrar no build.
    $auctions = [
        ['title' => 'Vintage Watch', 'price' => '250€', 'ends' => '10h left', 'color' => 'bg-amber-300',
         'pos' => 'md:absolute md:-rotate-12 md:left-[10%] md:top-12'],
        ['title' => 'Antique Vase', 'price' => '120€', 'ends' => '2d left', 'color' => 'bg-pink-200',
         'pos' => 'md:absolute md:rotate-3 md:left-1/2 md:-translate-x-1/2 md:top-0'],
        ['title' => 'Retro Camera', 'price' => '80€', 'ends' => '5h left', 'color' => 'bg-sky-300',
         'pos' => 'md:absolute md:rotate-12 md:right-[10%] md:top-20'],
    ];
@endphp

@section('content')
<section class="relative mx-auto flex min-h-[80vh] max-w-6xl flex-col items-center gap-10 px-4 py-10 md:block">
    @foreach ($auctions as $a)
        <x-auction-card :title="$a['title']" :price="$a['price']" :ends="$a['ends']" :color="$a['color']" :class="$a['pos']" />
    @endforeach

    <div class="text-center md:absolute md:inset-x-0 md:bottom-16">
        <p class="mb-4 text-sm">Going once, going twice, yours.</p>
        <h1 class="text-5xl leading-none md:text-8xl">Yabe²</h1>
    </div>
</section>
@endsection
