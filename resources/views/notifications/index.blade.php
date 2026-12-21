@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<section id="notifications" class="mx-auto max-w-4xl px-4 py-10">
    <h1 class="text-3xl">Notifications</h1>

    @error('hours')
        <p class="mt-4 text-sm text-red-700" role="alert">{{ $message }}</p>
    @enderror

    {{-- US63: snoozed types are hidden from the list and the badge until the time shown --}}
    @if ($snoozedTypes->isNotEmpty())
        <section class="mt-6" aria-labelledby="snoozed-heading">
            <h2 id="snoozed-heading" class="text-xl">Snoozed</h2>
            <ul class="mt-2 grid gap-2">
                @foreach ($snoozedTypes as $snoozed)
                    <li class="flex flex-wrap items-center gap-3">
                        <span>{{ $snoozed->label() }} until
                            <time datetime="{{ $snoozed->snoozed_until->toIso8601String() }}">{{ $snoozed->snoozed_until->toDayDateTimeString() }}</time></span>
                        <form method="POST" action="{{ route('users.notifications.unsnooze', [$user, $snoozed->type]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn-secondary" type="submit">Show again</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div id="notifications-content">
        @include('notifications.list')
    </div>
</section>
@endsection
