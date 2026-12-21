@extends('layouts.app')

@section('title', 'Reset password')

@section('content')
<form method="POST" action="{{ route('password.update') }}" class="form">
    @csrf
    <h1 class="flex justify-center">Choose a new password</h1>
    <input type="hidden" name="token" value="{{ $token }}">

    <x-input name="password" label="New Password" type="password" placeholder="At least 4 characters" required autofocus autocomplete="new-password" />
    <x-input name="password_confirmation" label="Confirm New Password" type="password" placeholder="Enter your password again" required autocomplete="new-password" />

    @error('token')
        <p class="error" role="alert">{{ $message }}</p>
    @enderror

    <button type="submit" class="btn">Reset password</button>
    <a class="text-center text-sm underline" href="{{ route('login') }}">Back to login</a>
</form>
@endsection
