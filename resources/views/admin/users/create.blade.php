@extends('layouts.app')

@section('title', 'Create account')

@section('content')
<form method="POST" action="{{ route('admin.users.store') }}" class="form">
    @csrf

    <h1 class="text-2xl">Create account</h1>

    <x-select
        name="account_type"
        label="Account type"
        :options="['member' => 'User', 'admin' => 'Administrator']"
        required
    />
    <x-input name="name" label="Name" placeholder="Full name" required autofocus autocomplete="off" />
    <x-input name="email" label="E-mail" type="email" placeholder="user@example.com" required maxlength="250" inputmode="email" autocomplete="off" />
    <x-input name="password" label="Password" type="password" placeholder="At least 4 characters" required autocomplete="new-password" />
    <x-input name="password_confirmation" label="Confirm Password" type="password" placeholder="Enter the password again" required autocomplete="new-password" />

    <button type="submit" class="btn">Create account</button>
    <a class="text-center text-sm underline" href="{{ route('admin.index') }}">Back to admin</a>
</form>
@endsection
