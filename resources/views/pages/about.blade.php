@extends('layouts.app')

@section('title', 'yabe² — About Us')

@section('content')
<article class="mx-auto max-w-3xl px-4 py-10">
    <h1 class="text-center text-3xl md:text-5xl">About Us</h1>
    <p class="mt-4 text-center text-sm">Going once, going twice, yours.</p>

    <section class="mt-10" aria-labelledby="about-platform">
        <h2 id="about-platform" class="text-xl mb-2">What is yabe²</h2>
        <p>
            yabe² is an online auction platform where anyone can browse and search active auctions,
            and registered users can create their own auctions and bid on items they want.
</p>
    </section>

    <section class="mt-8" aria-labelledby="about-mission">
        <h2 id="about-mission" class="text-xl mb-2">Our mission</h2>
        <p>
            Our mission is to make buying and selling through auctions simple, fair and transparent:
            every auction shows its full bidding history, so everyone can follow how the price was reached.
        </p>
    </section>

    <section class="mt-8" aria-labelledby="about-team">
        <h2 id="about-team" class="text-xl mb-2">Who we are</h2>
        <p>
            yabe² is developed and managed by group lbaw26162, as part of the LBAW course (2026/27):
        </p>
        <ul class="mt-2 list-disc pl-6">
            <li>Luís Torrão</li>
            <li>Dário Amaral</li>
            <li>David Ferreira</li>
            <li>David Gomes</li>
        </ul>
    </section>
</article>
@endsection
