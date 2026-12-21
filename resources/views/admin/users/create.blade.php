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
    <x-input name="password" label="Password" type="password" placeholder="At least 8 characters" required autocomplete="new-password" />
    <x-input name="password_confirmation" label="Confirm Password" type="password" placeholder="Enter the password again" required autocomplete="new-password" />

    <fieldset class="mt-2">
        <legend class="font-semibold">Administrator permissions</legend>
        <p class="text-sm text-neutral-600">Only applies when the account type is Administrator.</p>
        @error('permissions')
            <span id="permissions-error" class="error" role="alert">{{ $message }}</span>
        @enderror
        <div class="mt-2 space-y-4">
            @foreach ($permissions as $value => $label)
                <label class="flex items-center gap-2">
                    <input type="checkbox"
                           name="permissions[]"
                           value="{{ $value }}"
                           @checked(in_array($value, old('permissions', []), true))>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <button type="submit" class="btn">Create account</button>
    <a class="text-center text-sm underline" href="{{ route('admin.index') }}">Back to admin</a>
</form>
@endsection
