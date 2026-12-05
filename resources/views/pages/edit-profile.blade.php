@extends('layouts.app')

@section('title', 'Edit Profile')

@section('content')
<h1>Edit Profile</h1>

<form method="POST" action="{{ route('users.update', $user) }}" class="form">
    @csrf
    @method('PUT')

    <x-input name="name" label="Name" :value="$user->name" placeholder="Your full name" required maxlength="250" autocomplete="name" />
    <x-input name="email" label="E-mail" type="email" :value="$user->email" placeholder="you@example.com" required maxlength="250" inputmode="email" autocomplete="email" />
    <x-input name="profile_picture" label="Profile Picture" :value="$user->profile_picture" placeholder="e.g. /images/avatar.png" maxlength="2048" autocomplete="photo" />
    <x-input name="password" label="New Password" type="password" placeholder="Leave blank to keep current password" autocomplete="new-password" />
    <x-input name="password_confirmation" label="Confirm New Password" type="password" placeholder="Enter the new password again" autocomplete="new-password" />
    <x-input name="current_password" label="Current Password" type="password" placeholder="Required to change email or password" autocomplete="current-password" />

    <button type="submit" class="btn">Save Changes</button>
</form>

<h2>Change Password</h2>
<form method="POST" action="{{ route('users.password-reset', $user) }}" class="form">
    @csrf

    <x-input name="current_password" label="Current Password" type="password" placeholder="Enter your current password" required autocomplete="current-password" />
    <x-input name="password" label="New Password" type="password" placeholder="At least 4 characters" required autocomplete="new-password" />
    <x-input name="password_confirmation" label="Confirm New Password" type="password" placeholder="Enter the new password again" required autocomplete="new-password" />

    <button type="submit" class="btn">Change Password</button>
</form>
@endsection
