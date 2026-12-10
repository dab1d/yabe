{{-- Admin dashboard card: <x-admin-card route="admin.users.index" title="Find users">Text</x-admin-card>
     Until the route exists it renders as a plain box, not a link. --}}
@props(['route', 'title'])

@php($ready = Route::has($route))

<{{ $ready ? 'a' : 'div' }} @if ($ready) href="{{ route($route) }}" @endif
   @class(['flex flex-col rounded-lg border border-neutral-200 p-5', 'hover:border-neutral-900' => $ready])>
    <h3 class="text-lg">{{ $title }}</h3>
    <p class="mt-1 text-sm text-neutral-600">{{ $slot }}</p>
</{{ $ready ? 'a' : 'div' }}>
