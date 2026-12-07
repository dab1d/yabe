{{-- One notification; the actions of later US (mark as read, delete) go in the footer. --}}
<li>
    <article @class([
        'border-b border-neutral-200 pb-4 pl-3',
        'border-l-4 border-l-neutral-900' => ! $notification->is_read,
    ])>
        <header class="flex flex-wrap items-baseline gap-3">
            <h2 @class(['text-lg', 'font-semibold' => ! $notification->is_read])>{{ $notification->label() }}</h2>
            @unless ($notification->is_read)
                <span class="text-xs uppercase tracking-wide">Unread</span>
            @endunless
            <time class="text-sm text-neutral-600" datetime="{{ $notification->creation_date->toIso8601String() }}">
                {{ $notification->creation_date->diffForHumans() }}
            </time>
        </header>

        <p class="mt-1">{{ $notification->message }}</p>

        <footer class="mt-2 flex gap-4 text-sm">
            {{-- no link when the auction is gone or its page would answer 404 --}}
            @if (($auction = $notification->relatedAuction())?->isPublic())
                <a class="underline" href="{{ route('auctions.show', $auction) }}">View auction</a>
            @endif
            @unless ($notification->is_read)
                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_read" value="1">
                    <button class="underline" type="submit">Mark as read</button>
                </form>
            @endunless
        </footer>
    </article>
</li>
