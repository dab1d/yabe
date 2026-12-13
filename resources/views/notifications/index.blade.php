@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<section id="notifications" class="mx-auto max-w-4xl px-4 py-10">
    <h1 class="text-3xl">Notifications</h1>

    @if ($notifications->isEmpty())
        <p class="mt-10">You have no notifications yet.</p>
    @else
        <ol class="mt-10 grid gap-4">
            @foreach ($notifications as $notification)
                @include('notifications.item')
            @endforeach
        </ol>
    @endif
</section>
@endsection
