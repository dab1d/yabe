@extends('layouts.app')

@section('title', 'Forgot password')

@section('content')
<form method="POST" action="{{ route('password.email') }}" class="form">
    @csrf
    <h1 class="flex justify-center">Forgot your password?</h1>

    <x-input name="email" label="E-mail" type="email" placeholder="you@example.com" required autofocus inputmode="email" autocomplete="email" />

    <button type="submit" class="btn">Send reset link</button>
    <a class="text-center text-sm underline" href="{{ route('login') }}">Back to login</a>

    @if (session('status'))
        <p class="success" role="status">{{ session('status') }}</p>
    @endif
</form>
@endsection
