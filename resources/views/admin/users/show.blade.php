@extends('layouts.app')

@section('title', 'User details')

@section('content')
<section class="mx-auto max-w-5xl px-4 py-10">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl">{{ $user->name }}</h1>
        <a class="underline" href="{{ route('admin.users.index') }}">Back to users</a>
    </div>

    {{-- deleted accounts are also blocked, but not by an admin --}}
    <div class="mt-4 flex flex-wrap items-center gap-4">
        <span @class(['rounded-md px-4 py-2 text-sm', match (true) {
            $user->isAnonymized() => 'border border-neutral-300',
            $user->is_blocked => 'bg-red-100 text-red-800',
            default => 'bg-accent-1/40',
        }])>{{ $user->isAnonymized() ? 'Deleted' : ($user->is_blocked ? 'Blocked' : 'Active') }}</span>
        @can('updateAsAdmin', $user)
            <a href="{{ route('admin.users.edit', $user) }}" class="btn-secondary">Edit account</a>
        @endcan
        @if ($user->isMember() && ! $user->isAnonymized())
            @can('block', $user)
                @if (! $user->is_blocked && auth()->id() !== $user->id)
                    <form method="POST" action="{{ route('admin.users.block', $user) }}">
                        @csrf
                        <button type="submit" class="btn-danger">Block account</button>
                    </form>
                @elseif ($user->is_blocked)
                    <form method="POST" action="{{ route('admin.users.unblock', $user) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-secondary">Unblock account</button>
                    </form>
                @endif
            @endcan
            @can('deleteAsAdmin', $user)
                <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete this account? This action cannot be undone.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-danger">Delete account</button>
                </form>
            @endcan
        @endif
    </div>

    @error('block')
        <p class="mt-4 text-sm text-red-700" role="alert">{{ $message }}</p>
    @enderror

    <h2 class="mt-10 text-xl">Account</h2>
    @if ($user->profile_picture)
        <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="mt-4 size-32 rounded-full object-cover">
    @endif
    <dl class="mt-4 grid gap-2">
        <x-detail label="ID">{{ $user->id }}</x-detail>
        <x-detail label="E-mail">{{ $user->email }}</x-detail>
        <x-detail label="Role">{{ $user->admin ? 'Administrator' : 'User' }}</x-detail>
        <x-detail label="Registered">{{ $user->created_at->toFormattedDateString() }}</x-detail>
        <x-detail label="Sign-in method">{{ implode(' and ', $user->signInMethods()) ?: 'None' }}</x-detail>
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
                · {{ ucfirst($auction->status) }} · {{ $auction->start_date->toDayDateTimeString() }}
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
                · {{ number_format((float) $bid->amount, 2) }}€ · {{ $bid->bid_date->toDayDateTimeString() }}
            </p>
        @empty
            <p class="mt-2 text-neutral-600">No bids yet.</p>
        @endforelse
    @endif
</section>
@endsection
