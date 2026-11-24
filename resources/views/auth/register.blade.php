@extends('layouts.app')

@section('content')
<form method="POST" action="{{ route('register') }}" class="form">
    @csrf

    <x-input name="name" label="Name" required autofocus autocomplete="name" />
    <x-input name="email" label="E-mail" type="email" required maxlength="250" inputmode="email" autocomplete="email" />
    <x-input name="password" label="Password" type="password" required autocomplete="new-password" />
    <x-input name="password_confirmation" label="Confirm Password" type="password" required autocomplete="new-password" />

    <button type="submit" class="btn">Register</button>
    <a class="text-center text-sm underline" href="{{ route('login') }}">Already have an account? Sign in</a>
</form>
@endsection
