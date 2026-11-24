@extends('layouts.app')

@section('title', 'Edit Profile')

@section('content')
<h1>Edit Profile</h1>

<form method="POST" action="{{ route('users.update', $user) }}" class="form">
    @csrf
    @method('PUT')

    <x-input name="name" label="Name" :value="$user->name" required maxlength="250" autocomplete="name" />
    <x-input name="email" label="E-mail" type="email" :value="$user->email" required maxlength="250" inputmode="email" autocomplete="email" />
    <x-input name="profile_picture" label="Profile Picture" :value="$user->profile_picture" maxlength="2048" autocomplete="photo" />
    <x-input name="password" label="New Password" type="password" autocomplete="new-password" />
    <x-input name="password_confirmation" label="Confirm New Password" type="password" autocomplete="new-password" />
    <x-input name="current_password" label="Current Password" type="password" autocomplete="current-password" />

    <button type="submit" class="btn">Save Changes</button>
</form>
@endsection
