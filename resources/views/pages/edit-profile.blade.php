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
    <x-input name="current_password" label="Current Password" type="password" placeholder="Required to change email" autocomplete="current-password" />

    <button type="submit" class="btn">Save Changes</button>
</form>

<h2>Change Password</h2>
<form method="POST" action="{{ route('users.password', $user) }}" class="form">
    @csrf
    @method('PUT')

    <x-input name="current_password" label="Current Password" type="password" placeholder="Enter your current password" required autocomplete="current-password" />
    <x-input name="password" label="New Password" type="password" placeholder="At least 4 characters" required autocomplete="new-password" />
    <x-input name="password_confirmation" label="Confirm New Password" type="password" placeholder="Enter the new password again" required autocomplete="new-password" />

    <button type="submit" class="btn">Change Password</button>
</form>

{{-- US04: account deletion (BR09) --}}
@can('delete', $user)
    <section aria-labelledby="delete-account-title" class="mt-10">
        <h2 id="delete-account-title">Delete account</h2>
        <p>Your name, e-mail, password and profile picture are erased, and your followed auctions, automatic bids, notifications and credit balance are removed.</p>
        <p>Your bids, auctions, reviews, reports and transactions stay on the platform, shown as "{{ $user::DELETED_NAME }}". This cannot be undone.</p>
        <p>You cannot delete your account while you have active auctions or are the highest bidder on one.</p>

        @error('delete_account')
            <p class="error" role="alert">{{ $message }}</p>
        @enderror

        <form method="POST" action="{{ route('users.destroy', $user) }}" class="form">
            @csrf
            @method('DELETE')

            <x-input name="delete_password" label="Current Password" type="password" placeholder="Required to delete your account" required autocomplete="current-password" />

            <button type="submit" class="btn">Delete my account</button>
        </form>
    </section>
@endcan
@endsection
