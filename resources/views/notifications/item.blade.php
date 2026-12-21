{{-- One notification; the delete action from a later US goes in the footer. --}}
<li>
    <article class="border-b border-neutral-200 pb-4">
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

        <footer class="mt-2 flex flex-wrap items-center gap-2 text-sm">
            {{-- no link when the auction is gone or its page would answer 404 --}}
            @if (($auction = $notification->relatedAuction())?->isPublic())
                <a class="btn" href="{{ route('auctions.show', $auction) }}">View auction</a>
            @endif
            @unless ($notification->is_read)
                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                    @csrf
                    @method('PATCH')
                    <button class="btn-secondary" type="submit">Mark as read</button>
                </form>
            @endunless
            {{-- US63: hides every notification of this type for a while --}}
            <form method="POST" action="{{ route('notifications.snooze', $notification) }}" class="flex items-center gap-2">
                @csrf
                @method('PATCH')
                <label for="snooze-{{ $notification->id }}">Snooze "{{ $notification->label() }}" for</label>
                <select id="snooze-{{ $notification->id }}" name="hours" required>
                    @foreach (\App\Models\Notification::SNOOZE_OPTIONS as $hours => $text)
                        <option value="{{ $hours }}">{{ $text }}</option>
                    @endforeach
                </select>
                <button class="btn-secondary" type="submit">Snooze</button>
            </form>
        </footer>
    </article>
</li>
