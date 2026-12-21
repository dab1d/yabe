@extends('layouts.app')

@section('title', 'Manage auctions')

@section('content')
<section class="mx-auto max-w-5xl px-4 py-10">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl">Manage auctions</h1>
        <a class="underline" href="{{ route('admin.index') }}">Back to admin</a>
    </div>

    <form method="GET" action="{{ route('admin.auctions.index') }}" role="search" class="mt-6 flex flex-wrap items-end gap-4 text-sm">
        <label class="flex flex-col gap-1">
            Search
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Keywords, exact title, or #ID…" maxlength="255"
                   class="rounded border border-neutral-300 px-3 py-2">
        </label>
        <label class="flex flex-col gap-1">
            Status
            <select name="status" class="rounded border border-neutral-300 px-3 py-2">
                <option value="">All statuses</option>
                @foreach (App\Models\Auction::STATUSES as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1">
            Category
            <select name="category" class="rounded border border-neutral-300 px-3 py-2">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected(($filters['category'] ?? null) == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="btn">Apply filters</button>
        <a href="{{ route('admin.auctions.index') }}" class="text-neutral-600 underline hover:text-neutral-900">Clear filters</a>
    </form>

    @if ($errors->any())
        <div class="mt-4 text-sm text-red-600" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($auctions->isEmpty())
        <p class="mt-6 text-neutral-600" role="status">No auctions found.</p>
    @else
        <div class="mt-6 space-y-3">
            @foreach ($auctions as $auction)
                <article class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-neutral-200 p-4">
                    <div>
                        <h2 class="text-lg">
                            {{-- draft and stopped auctions have no public page (404) --}}
                            @if ($auction->isPublic())
                                <a class="underline" href="{{ route('auctions.show', $auction) }}">{{ $auction->title }}</a>
                            @else
                                {{ $auction->title }}
                            @endif
                        </h2>
                        <p class="text-sm text-neutral-600">
                            #{{ $auction->id }} · {{ $auction->item?->category->name ?? 'No category' }} ·
                            Seller: <a class="underline" href="{{ route('users.show', $auction->owner) }}">{{ $auction->owner->name }}</a>
                        </p>
                        <p class="text-sm text-neutral-600">
                            {{ number_format($auction->currentPrice(), 2) }}€ ·
                            {{ $auction->bids_count }} {{ Str::plural('bid', $auction->bids_count) }} ·
                            {{ $auction->start_date->toDayDateTimeString() }} –
                            {{ $auction->end_date->toDayDateTimeString() }}
                        </p>
                    </div>
                    <div class="flex items-center gap-4">
                        <span @class(['rounded-md px-4 py-2 text-sm', match ($auction->status) {
                            'active' => 'bg-accent-1/40',
                            'ended' => 'bg-accent-3/40',
                            'stopped' => 'bg-accent-2/40',
                            default => 'border border-neutral-300',
                        }])>{{ ucfirst($auction->status) }}</span>
                        @if ($auction->status === 'active')
                            <form method="POST" action="{{ route('admin.auctions.stop', $auction) }}" onsubmit="return confirm('Stop this auction? This action cannot be undone.')">
                                @csrf
                                <button type="submit" class="btn">Stop auction</button>
                            </form>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $auctions->links() }}</div>
    @endif
</section>
@endsection
