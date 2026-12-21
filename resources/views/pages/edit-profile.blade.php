@extends('layouts.app')

@section('title', 'Edit Profile')

@section('content')
<div class="mx-auto flex max-w-2xl flex-col gap-8 px-4 py-10">
    <header class="flex flex-col items-center gap-2 text-center">
        <h1 class="text-3xl">Edit Profile</h1>
        <a href="{{ route('users.show', $user) }}" class="text-sm underline">Back to profile</a>
    </header>

    <form method="POST" action="{{ route('users.update', $user) }}" class="form mt-0 w-full max-w-none" aria-labelledby="details-title">
        @csrf
        @method('PUT')
        <h2 id="details-title" class="mb-2 text-xl">Profile details</h2>

        <x-input name="name" label="Name" :value="$user->name" placeholder="Your full name" required maxlength="250" autocomplete="name" />
        <x-input name="email" label="E-mail" type="email" :value="$user->email" placeholder="you@example.com" required maxlength="250" inputmode="email" autocomplete="email" />
        @if ($user->password_hash)
            <x-input name="current_password" label="Current Password" type="password" placeholder="Enter your current password" hint="Only needed if you change your e-mail." autocomplete="current-password" />
        @endif

        <button type="submit" class="btn mt-2">Save Changes</button>
    </form>

    {{-- US06, US07 / FR.023: avatar upload --}}
    <form method="POST" action="{{ route('users.profilePicture.store', $user) }}" enctype="multipart/form-data" class="form mt-0 w-full max-w-none" aria-labelledby="avatar-title">
        @csrf
        <h2 id="avatar-title" class="mb-2 text-xl">Profile Picture</h2>

        <label for="avatar">New avatar image</label>
        <input id="avatar" type="file" name="profile_picture" accept="image/jpeg,image/png,image/webp" required>
        @error('profile_picture')
            <span class="error" role="alert">{{ $message }}</span>
        @enderror

        <button type="submit" class="btn mt-2">Update Profile Picture</button>
    </form>

    <form method="POST" action="{{ route('users.password', $user) }}" class="form mt-0 w-full max-w-none" aria-labelledby="password-title">
        @csrf
        @method('PUT')
        <h2 id="password-title" class="mb-2 text-xl">{{ $user->password_hash ? 'Change Password' : 'Set Password' }}</h2>

        @if ($user->password_hash)
            <x-input name="current_password" id="password_current_password" label="Current Password" type="password" placeholder="Enter your current password" required autocomplete="current-password" />
        @endif
        <x-input name="password" label="New Password" type="password" placeholder="At least 8 characters" required autocomplete="new-password"
                 help="Use at least 8 characters, including letters, numbers and symbols. After changing it, sign in with the new password." />
        <x-input name="password_confirmation" label="Confirm New Password" type="password" placeholder="Enter your new password again" required autocomplete="new-password" />

        <button type="submit" class="btn mt-2">Change Password</button>
    </form>

    {{-- US04: account deletion (BR09) --}}
    @can('delete', $user)
        <form method="POST" action="{{ route('users.destroy', $user) }}" class="form mt-0 w-full max-w-none border-red-300" aria-labelledby="delete-account-title">
            @csrf
            @method('DELETE')
            <h2 id="delete-account-title" class="text-xl text-red-700">Delete account</h2>

            <div class="mb-2 flex flex-col gap-2 text-sm text-neutral-600">
                <p>Your name, e-mail, password and profile picture are erased, and your followed auctions, automatic bids, notifications and credit balance are removed.</p>
                <p>Your bids, auctions, reviews, reports and transactions stay on the platform, shown as "{{ $user::DELETED_NAME }}". This cannot be undone.</p>
                <p>You cannot delete your account while you have active auctions or are the highest bidder on one.</p>
            </div>

            @error('delete_account')
                <p class="error" role="alert">{{ $message }}</p>
            @enderror

            @if ($user->password_hash)
                <x-input name="delete_password" label="Current Password" type="password" placeholder="Enter your password to confirm" required autocomplete="current-password" />
            @endif

            <button type="submit" class="btn-danger mt-2">Delete my account</button>
        </form>
    @endcan
</div>
@endsection
