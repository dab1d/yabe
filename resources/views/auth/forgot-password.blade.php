@extends('layouts.app')

@section('content')
<form method="POST" action="{{ route('forgot-password') }}" class="form">
    @csrf

    <x-input name="email" label="E-mail" type="email" placeholder="you@example.com" required autofocus inputmode="email" autocomplete="email" />

    <button type="submit" class="btn">Send reset link</button>
    <a class="text-center text-sm underline" href="{{ route('login') }}">Back to login</a>

    @if (session('status'))
        <p class="success" role="status">{{ session('status') }}</p>
    @endif
</form>
@endsection
