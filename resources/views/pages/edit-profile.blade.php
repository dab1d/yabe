@extends('layouts.app')

@section('title', 'Edit Profile')

@section('content')
<h1>Edit Profile</h1>

<form method="POST" action="{{ route('users.update', $user) }}" class="form">
    @csrf
    @method('PUT')

    <label for="name">Name</label>
    <input
        id="name"
        name="name"
        type="text"
        value="{{ old('name', $user->name) }}"
        required
        maxlength="250"
        autocomplete="name"
        @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
    >
    @error('name')
        <span id="name-error" class="error" role="alert">{{ $message }}</span>
    @enderror

    <label for="email">E-mail</label>
    <input
        id="email"
        name="email"
        type="email"
        value="{{ old('email', $user->email) }}"
        required
        maxlength="250"
        autocomplete="email"
        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
    >
    @error('email')
        <span id="email-error" class="error" role="alert">{{ $message }}</span>
    @enderror

    <label for="profile_picture">Profile Picture</label>
    <input
        id="profile_picture"
        name="profile_picture"
        type="text"
        value="{{ old('profile_picture', $user->profile_picture) }}"
        maxlength="2048"
        autocomplete="photo"
    >

    <label for="password">New Password</label>
    <input
        id="password"
        name="password"
        type="password"
        autocomplete="new-password"
        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
    >
    @error('password')
        <span id="password-error" class="error" role="alert">{{ $message }}</span>
    @enderror

    <label for="password_confirmation">Confirm New Password</label>
    <input
        id="password_confirmation"
        name="password_confirmation"
        type="password"
        autocomplete="new-password"
    >

    <label for="current_password">Current Password</label>
    <input
        id="current_password"
        name="current_password"
        type="password"
        autocomplete="current-password"
        @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror
    >
    @error('current_password')
        <span id="current_password-error" class="error" role="alert">{{ $message }}</span>
    @enderror

    <button type="submit" class="btn">Save Changes</button>
</form>
@endsection
