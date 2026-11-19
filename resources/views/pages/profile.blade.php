@extends('layouts.app')

@section('title', $user->name . ' — Profile')

@section('content')
<section class="mx-auto max-w-6xl px-4 py-10">
    <div class="flex flex-col items-center gap-6">

        {{-- Avatar --}}
        @if ($user->profile_picture)
            <img src="{{ asset($user->profile_picture) }}" alt="{{ $user->name }}" class="profile-avatar">
        @else
            <div class="profile-avatar-fallback" aria-hidden="true">
                {{ strtoupper(mb_substr($user->name, 0, 1)) }}
            </div>
        @endif

        {{-- Name --}}
        <h1 class="text-3xl">{{ $user->name }}</h1>

        {{-- Status badges (BR09: deleted users are anonymised and blocked) --}}
        @if ($user->is_blocked)
            @if ($user->name === 'Deleted user')
                <span class="profile-badge profile-badge--deleted">Deleted account</span>
            @else
                <span class="profile-badge profile-badge--blocked">Blocked</span>
            @endif
        @endif

        {{-- Member since --}}
        <p class="text-sm text-gray-500">
            Member since {{ $user->created_at->format('F Y') }}
        </p>

        {{-- Private info (owner only) --}}
        @if ($isOwner)
            <div class="profile-private">
                <h2 class="text-xl mb-4">Account details</h2>

                <dl class="profile-details">
                    <dt>Email</dt>
                    <dd>{{ $user->email }}</dd>

                    @if ($user->authenticatedUser)
                        <dt>Credit balance</dt>
                        <dd>{{ number_format($user->authenticatedUser->credit_balance, 2) }}€</dd>
                    @endif
                </dl>
            </div>
        @endif

    </div>
</section>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}">
@endpush
