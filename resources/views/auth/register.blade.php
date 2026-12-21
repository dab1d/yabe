@extends('layouts.app')

@section('title', 'Sign up')

@section('content')
<form method="POST" action="{{ route('register') }}" class="form">
    @csrf
    <h1 class="flex justify-center">Create an account</h1>

    <x-input name="name" label="Name" placeholder="Your full name" required autofocus autocomplete="name" />
    <x-input name="email" label="E-mail" type="email" placeholder="you@example.com" required maxlength="250" inputmode="email" autocomplete="email" />
    <x-input name="password" label="Password" type="password" placeholder="At least 8 characters" required autocomplete="new-password"
             help="Choose a password with at least 8 characters, including letters, numbers and symbols. Type it again in Confirm Password to make sure it matches." />
    <x-input name="password_confirmation" label="Confirm Password" type="password" placeholder="Enter your password again" required autocomplete="new-password" />

    <button type="submit" class="btn">Register</button>
    <a class="text-center text-sm underline" href="{{ route('auth.google.redirect') }}">Sign up with Google</a>
    <a class="text-center text-sm underline" href="{{ route('login') }}">Already have an account? Sign in</a>
</form>
@endsection
