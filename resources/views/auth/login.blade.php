@extends('layouts.app')

@section('content')
<form method="POST" action="{{ route('login') }}" class="form">
    @csrf

    <x-input name="email" label="E-mail" type="email" required autofocus inputmode="email" autocomplete="email" />
    <x-input name="password" label="Password" type="password" required autocomplete="current-password" />

    <button type="submit" class="btn">Login</button>
    <a class="text-center text-sm underline" href="{{ route('register') }}">No account? Sign up</a>

    @if (session('status'))
        <p class="success" role="status">{{ session('status') }}</p>
    @endif
</form>
@endsection
