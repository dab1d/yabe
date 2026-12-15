@if ($notifications->isEmpty())
    <p class="mt-10">You have no notifications yet.</p>
@else
    <ol class="mt-10 grid gap-4">
        @foreach ($notifications as $notification)
            @include('notifications.item')
        @endforeach
    </ol>
@endif
