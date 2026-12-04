@extends('layouts.app')

@section('title', 'yabe² — Contact Us')

@section('content')
<article class="mx-auto max-w-3xl px-4 py-10">
    <h1 class="text-center text-3xl md:text-5xl">Contact Us</h1>
    <p class="mt-4 text-center text-sm">Questions, problems or feedback? Get in touch.</p>

    <dl class="mt-10 grid gap-6">
        <div>
            <dt class="text-xl">E-mail</dt>
            <dd class="mt-1"><a href="mailto:support@yabe.example">support@yabe.example</a></dd>
        </div>
        <div>
            <dt class="text-xl">Address</dt>
            <dd class="mt-1">
                <address class="not-italic">
                    Faculdade de Engenharia da Universidade do Porto<br>
                    Rua Dr. Roberto Frias, 4200-465 Porto, Portugal
                </address>
            </dd>
        </div>
        <div>
            <dt class="text-xl">Team</dt>
            <dd class="mt-1">Group lbaw26162 — LBAW 2026/27</dd>
        </div>
    </dl>
</article>
@endsection
