{{-- Admin dashboard card: <x-admin-card route="admin.users.index" title="Find users" color="bg-accent-1">Text</x-admin-card>
     Until the route exists it is an <a> without href (an HTML placeholder link, not clickable). --}}
@props(['route', 'title', 'color'])

@php($ready = Route::has($route))

<a @if ($ready) href="{{ route($route) }}" @endif
   @class(['flex flex-col rounded-lg border border-neutral-200 p-5', $ready ? 'hover:border-neutral-900' : 'bg-neutral-50'])>
    <span class="size-3 rounded-full {{ $color }}" aria-hidden="true"></span>
    <h3 class="mt-4 text-lg">{{ $title }} @unless ($ready)<small class="text-xs uppercase text-neutral-500">· Coming soon</small>@endunless</h3>
    <p class="mt-1 text-sm text-neutral-600">{{ $slot }}</p>
</a>
