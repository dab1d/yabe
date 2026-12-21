@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<section id="notifications" class="mx-auto max-w-4xl px-4 py-10">
    <h1 class="text-3xl">Notifications</h1>

    <div id="notifications-content">
        @include('notifications.list')
    </div>
</section>
@endsection
