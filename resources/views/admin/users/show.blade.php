@extends('layouts.app')

@section('title', 'User details')

@php
    // deleted accounts are also blocked, but not by an admin
    $deleted = $user->is_blocked && $user->name === $user::DELETED_NAME;
    // a deleted account keeps a random password that nobody knows
    $signIn = $deleted ? [] : array_filter([
        $user->password_hash !== null ? 'Password' : null,
        $user->google_id !== null ? 'Google' : null,
    ]);
@endphp

@section('content')
<section class="mx-auto max-w-5xl px-4 py-10">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl">{{ $user->name }}</h1>
        <a class="underline" href="{{ route('admin.users.index') }}">Back to users</a>
    </div>

    <div class="mt-4 flex flex-wrap items-center gap-4">
        <span @class(['rounded-md px-4 py-2 text-sm', match (true) {
            $deleted => 'border border-neutral-300',
            $user->is_blocked => 'bg-red-100 text-red-800',
            default => 'bg-accent-1/40',
        }])>{{ $deleted ? 'Deleted' : ($user->is_blocked ? 'Blocked' : 'Active') }}</span>
        {{-- #37: turn this into a link to the edit form. Block and delete also go here. --}}
        <button type="button" class="btn-secondary cursor-not-allowed opacity-50" disabled>Edit</button>
    </div>

    <h2 class="mt-10 text-xl">Account</h2>
    @if ($user->profile_picture)
        <img src="{{ asset($user->profile_picture) }}" alt="{{ $user->name }}" class="mt-4 size-32 rounded-full object-cover">
    @endif
    <dl class="mt-4 grid gap-2">
        <x-detail label="ID">{{ $user->id }}</x-detail>
        <x-detail label="E-mail">{{ $user->email }}</x-detail>
        <x-detail label="Role">{{ $user->isAdmin() ? 'Administrator' : 'User' }}</x-detail>
        <x-detail label="Registered">{{ $user->created_at->toFormattedDateString() }}</x-detail>
        <x-detail label="Sign-in method">{{ implode(' and ', $signIn) ?: 'None' }}</x-detail>
        @if ($user->authenticatedUser)
            <x-detail label="Credit balance">{{ number_format((float) $user->authenticatedUser->credit_balance, 2) }}€</x-detail>
        @endif
    </dl>

    {{-- BR.101: admins can't sell or bid, so they have no activity --}}
    @if ($user->authenticatedUser)
        <h2 class="mt-10 text-xl">Activity</h2>
        <dl class="mt-4 grid gap-2">
            <x-detail label="Auctions created">{{ $user->auctions_count }}</x-detail>
            <x-detail label="Bids placed">{{ $user->bids_count }}</x-detail>
            <x-detail label="Reviews received">{{ $reviews['count'] }}{{ $reviews['rating'] !== null ? " ({$reviews['rating']} / 5)" : '' }}</x-detail>
            <x-detail label="Reports submitted">{{ $user->reports_count }}</x-detail>
        </dl>

        <h3 class="mt-8 text-lg">Latest auctions</h3>
        @forelse ($auctions as $auction)
            <p class="border-b border-neutral-200 py-2">
                {{-- draft and stopped auctions have no public page (404) --}}
                @if ($auction->isPublic())
                    <a class="underline" href="{{ route('auctions.show', $auction) }}">{{ $auction->title }}</a>
                @else
                    {{ $auction->title }}
                @endif
                · {{ ucfirst($auction->status) }} · {{ \Carbon\Carbon::parse($auction->start_date)->toDayDateTimeString() }}
            </p>
        @empty
            <p class="mt-2 text-neutral-600">No auctions yet.</p>
        @endforelse

        <h3 class="mt-8 text-lg">Latest bids</h3>
        @forelse ($bids as $bid)
            <p class="border-b border-neutral-200 py-2">
                @if ($bid->auction->isPublic())
                    <a class="underline" href="{{ route('auctions.show', $bid->auction) }}">{{ $bid->auction->title }}</a>
                @else
                    {{ $bid->auction->title }}
                @endif
                · {{ number_format((float) $bid->amount, 2) }}€ · {{ \Carbon\Carbon::parse($bid->bid_date)->toDayDateTimeString() }}
            </p>
        @empty
            <p class="mt-2 text-neutral-600">No bids yet.</p>
        @endforelse
    @endif
</section>
@endsection
