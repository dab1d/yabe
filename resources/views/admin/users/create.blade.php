@extends('layouts.app')

@section('title', 'Create admin account')

{{-- US24 (R503): same fields as sign-up; the new account is an administrator --}}
@section('content')
<form method="POST" action="{{ route('admin.users.store') }}" class="form">
    @csrf

    <h1 class="text-2xl">Create admin account</h1>

    <x-input name="name" label="Name" placeholder="Full name" required autofocus autocomplete="off" />
    <x-input name="email" label="E-mail" type="email" placeholder="admin@example.com" required maxlength="250" inputmode="email" autocomplete="off" />
    <x-input name="password" label="Password" type="password" placeholder="At least 4 characters" required autocomplete="new-password" />
    <x-input name="password_confirmation" label="Confirm Password" type="password" placeholder="Enter the password again" required autocomplete="new-password" />

    <button type="submit" class="btn">Create admin</button>
    <a class="text-center text-sm underline" href="{{ route('admin.index') }}">Back to admin</a>
</form>
@endsection
