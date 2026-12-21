@extends('layouts.app')

@section('title', 'Review reports')

@section('content')
<section class="mx-auto max-w-5xl px-4 py-10">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl">Review reports</h1>
        <a class="underline" href="{{ route('admin.index') }}">Back to admin</a>
    </div>

    <form method="GET" action="{{ route('admin.reports.index') }}" class="mt-6 flex flex-wrap items-end gap-4 text-sm">
        <label class="flex flex-col gap-1">
            Status
            <select name="status" class="rounded border border-neutral-300 px-3 py-2">
                <option value="pending" @selected($status === 'pending')>Pending</option>
                <option value="resolved" @selected($status === 'resolved')>Resolved</option>
                <option value="dismissed" @selected($status === 'dismissed')>Dismissed</option>
                <option value="all" @selected($status === 'all')>All reports</option>
            </select>
        </label>
        <button type="submit" class="btn">Apply filter</button>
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

    @if ($reports->isEmpty())
        <p class="mt-6 text-neutral-600" role="status">No reports found.</p>
    @else
        <div class="mt-6 space-y-3">
            @foreach ($reports as $report)
                <article class="rounded-lg border border-neutral-200 p-4">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg">
                                {{-- the owner may have deleted the auction; the report stays for the history (TRAN08) --}}
                                @if (! $report->auction)
                                    Deleted auction
                                @elseif ($report->auction->isPublic())
                                    <a class="underline" href="{{ route('auctions.show', $report->auction) }}">
                                        {{ $report->auction->title }}
                                    </a>
                                @else
                                    {{ $report->auction->title }}
                                @endif
                            </h2>
                            <p class="text-sm text-neutral-600">
                                Report #{{ $report->id }} &middot;
                                By {{ $report->author?->name ?? 'Unknown user' }} &middot;
                                {{ $report->report_date->toFormattedDateString() }}
                            </p>
                            @if ($report->auction?->owner)
                                <p class="text-sm text-neutral-600">
                                    Seller: <a class="underline" href="{{ route('users.show', $report->auction->owner) }}">{{ $report->auction->owner->name }}</a>
                                </p>
                            @endif
                        </div>
                        <span @class(['rounded-md px-3 py-1 text-sm', $report->status === 'pending' ? 'bg-accent-2/40' : 'bg-neutral-100'])>
                            {{ ucfirst($report->status) }}
                        </span>
                    </div>
                    <p class="mt-4 whitespace-pre-wrap">{{ $report->reason }}</p>

                    @if ($report->status === 'pending')
                        <div class="mt-4 flex flex-wrap gap-3">
                            <form method="POST" action="{{ route('admin.reports.resolve', $report) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn">Resolve report</button>
                            </form>
                            <form method="POST" action="{{ route('admin.reports.dismiss', $report) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="rounded border border-neutral-300 px-4 py-2">Dismiss report</button>
                            </form>
                            {{-- US60 / US21: act on the reported auction or its seller, then resolve the report --}}
                            @if ($report->auction?->status === 'active')
                                <form method="POST" action="{{ route('admin.auctions.stop', $report->auction) }}" onsubmit="return confirm('Stop this auction? This action cannot be undone.')">
                                    @csrf
                                    <button type="submit" class="btn-danger">Stop auction</button>
                                </form>
                            @endif
                            @if ($report->auction?->owner && ! $report->auction->owner->is_blocked)
                                @can('block', $report->auction->owner)
                                    <form method="POST" action="{{ route('admin.users.block', $report->auction->owner) }}" onsubmit="return confirm('Block this seller?')">
                                        @csrf
                                        <button type="submit" class="btn-danger">Block seller</button>
                                    </form>
                                @endcan
                            @endif
                        </div>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $reports->links() }}</div>
    @endif
</section>
@endsection
