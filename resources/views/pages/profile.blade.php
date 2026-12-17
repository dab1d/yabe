@extends('layouts.app')

@section('title', $user->name . ' — Profile')

@section('content')
<section class="mx-auto max-w-6xl px-4 py-10">
    <div class="flex flex-col items-center gap-6">

        {{-- Avatar --}}
        <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="size-32 rounded-full object-cover">

        {{-- Name --}}
        <h1 class="text-3xl">{{ $user->name }}</h1>

        @can('update', $user)
            <a href="{{ route('users.edit', $user) }}" class="btn-secondary">Edit Profile</a>
        @endcan

        {{-- US21 / US22 / FR.043: admins block and unblock accounts from their profile page --}}
        @can('block', $user)
            @if (!$user->is_blocked && auth()->id() !== $user->id)
                <form method="POST" action="{{ route('admin.users.block', $user) }}">
                    @csrf
                    <button type="submit" class="btn-danger">Block account</button>
                </form>
            @elseif ($user->is_blocked && ! $user->isAnonymized())
                <form method="POST" action="{{ route('admin.users.unblock', $user) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-secondary">Unblock account</button>
                </form>
            @endif
        @endcan

        @error('block')
            <p class="error" role="alert">{{ $message }}</p>
        @enderror

        {{-- Status badge (deleted accounts are also blocked, but not by an admin) --}}
        @if ($user->is_blocked && ! $user->isAnonymized())
            <span class="inline-block rounded-full bg-red-100 px-3 py-1 text-xs font-medium uppercase tracking-wide text-red-800">Blocked</span>
        @endif

        {{-- Member since --}}
        <p class="text-sm text-neutral-500">
            Member since {{ $user->created_at->format('F Y') }}
        </p>

        {{-- Reputation --}}
        <div class="w-full max-w-md text-center">
            <h2 class="text-xl mb-2">Reputation</h2>
            @if ($rating !== null)
                <p>{{ $rating }} / 5 · {{ $reviewCount }} {{ $reviewCount === 1 ? 'review' : 'reviews' }}</p>
            @else
                <p class="text-neutral-500">No reviews yet.</p>
            @endif
        </div>

        {{-- Sales history --}}
        <div class="w-full max-w-md text-center">
            <h2 class="text-xl mb-2">Sales history</h2>
            @forelse ($sales as $auction)
                <p class="border-b py-2">
                    <a href="{{ route('auctions.show', $auction) }}">{{ $auction->title }}</a>
                    · ended {{ \Carbon\Carbon::parse($auction->end_date)->toDayDateTimeString() }}
                </p>
            @empty
                <p class="text-center text-neutral-500">No sales yet.</p>
            @endforelse
        </div>

        {{-- Private info (owner only) --}}
        @can('update', $user)
            <div class="mt-6 w-full max-w-md border border-neutral-200 rounded-lg p-6">
                <h2 class="text-xl mb-4">Account details</h2>

                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2">
                    <dt class="font-medium text-neutral-500">Email</dt>
                    <dd class="text-neutral-900">{{ $user->email }}</dd>

                    @if ($user->authenticatedUser)
                        <dt class="font-medium text-neutral-500">Credit balance</dt>
                        <dd class="text-neutral-900">{{ number_format($user->authenticatedUser->credit_balance, 2) }}€</dd>
                    @endif
                </dl>

                @can('deposit', $user)
                    <a href="{{ route('users.credit', $user) }}" class="btn-secondary mt-4 inline-block">Add Credit</a>
                @endcan
            </div>
        @endcan

        @if ($notifications !== null)
            <section aria-labelledby="profile-notifications-title" class="mt-6 w-full max-w-md">
                <h2 id="profile-notifications-title" class="text-xl">Notifications</h2>
                <div id="notifications-content" data-notifications-url="{{ route('users.notifications', ['user' => $user, 'preview' => 1]) }}">
                    @include('notifications.list')
                </div>
            </section>
        @endif

    </div>
</section>
@endsection
