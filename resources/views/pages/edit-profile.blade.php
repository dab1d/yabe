@extends('layouts.app')

@section('title', 'Edit Profile')

@section('content')
<h1>Edit Profile</h1>

<form method="POST" action="{{ route('users.update', $user) }}" class="form" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <x-input name="name" label="Name" :value="$user->name" placeholder="Your full name" required maxlength="250" autocomplete="name" />
    <x-input name="email" label="E-mail" type="email" :value="$user->email" placeholder="you@example.com" required maxlength="250" inputmode="email" autocomplete="email" />
    @if ($user->profilePictureUrl())
        <img src="{{ $user->profilePictureUrl() }}" alt="Current profile picture" class="size-24 rounded-full object-cover">
        <label class="flex items-center gap-2">
            <input type="checkbox" name="remove_profile_picture" value="1">
            Remove current picture
        </label>
    @endif
    <x-input name="profile_picture" type="file" label="Profile Picture" accept="image/*" hint="JPEG, PNG, GIF or WebP, up to 2 MB." />
    <x-input name="password" label="New Password" type="password" placeholder="Leave blank to keep current password" autocomplete="new-password" />
    <x-input name="password_confirmation" label="Confirm New Password" type="password" placeholder="Enter the new password again" autocomplete="new-password" />
    <x-input name="current_password" label="Current Password" type="password" placeholder="Required to change email or password" autocomplete="current-password" />

    <button type="submit" class="btn">Save Changes</button>
</form>
@endsection
