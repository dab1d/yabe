@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
<form method="POST" action="{{ route('login') }}" class="form">
    @csrf
    <h1 class="flex justify-center">Sign in</h1>

    <x-input name="email" label="E-mail" type="email" placeholder="you@example.com" required autofocus inputmode="email" autocomplete="email" />
    <x-input name="password" label="Password" type="password" placeholder="Enter your password" required autocomplete="current-password" />

    <button type="submit" class="btn">Login</button>
    <a class="text-center text-sm underline" href="{{ route('auth.google.redirect') }}">Sign in with Google</a>
    <a class="text-center text-sm underline" href="{{ route('forgot-password') }}">Forgot your password?</a>
    <a class="text-center text-sm underline" href="{{ route('register') }}">No account? Sign up</a>

    @if (session('status'))
        <p class="success" role="status">{{ session('status') }}</p>
    @endif
</form>
@endsection
