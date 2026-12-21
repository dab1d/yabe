{{-- US63: shown wherever the snooze form is (notifications page and profile preview) --}}
@error('hours')
    <p class="mt-4 text-sm text-red-700" role="alert">{{ $message }}</p>
@enderror

{{-- only the notifications page passes the snoozed types; inside the list so real-time refreshes update it --}}
@isset($snoozedTypes)
    @include('notifications.snoozed')
@endisset

@if ($notifications->isEmpty())
    <p class="mt-10">You have no notifications yet.</p>
@else
    <ol class="mt-10 grid gap-4">
        @foreach ($notifications as $notification)
            @include('notifications.item')
        @endforeach
    </ol>
@endif
