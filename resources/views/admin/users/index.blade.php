@extends('layouts.app')

@section('title', 'Find users')

@section('content')
<section class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="text-3xl">Find users</h1>
    <p class="mt-2 text-neutral-600">Search accounts by name or e-mail.</p>

    <form method="GET" action="{{ route('admin.users.index') }}" role="search" class="mt-8">
        <label for="q" class="sr-only">Search accounts by name or e-mail</label>
        <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Search accounts by name or e-mail…" maxlength="250"
               class="w-full max-w-md border-b border-neutral-200 px-4 py-2">
        <button class="mx-4" type="submit">Search</button>
        @if ($q !== null)
            <a href="{{ route('admin.users.index') }}" class="text-sm text-neutral-600 underline hover:text-neutral-900">Clear search</a>
        @endif
    </form>

    <p class="mt-8 text-sm text-neutral-600">
        {{ $users->count() }} {{ $users->count() === 1 ? 'account' : 'accounts' }}
    </p>

    <div class="mt-4 grid gap-4">
        @forelse ($users as $user)
            <article class="flex flex-wrap items-center justify-between gap-4 border-b border-neutral-200 pb-4">
                <div>
                    <h2 class="text-xl">
                        <a class="underline" href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a>
                    </h2>
                    <p class="text-sm text-neutral-600">{{ $user->email }}</p>
                </div>
                <dl class="flex flex-wrap gap-4 text-sm">
                    <div>
                        <dt class="inline font-semibold">Role:</dt>
                        <dd class="inline">{{ $user->admin_exists ? 'Administrator' : 'User' }}</dd>
                    </div>
                    <div>
                        <dt class="inline font-semibold">Status:</dt>
                        <dd class="inline">{{ $user->is_blocked ? 'Blocked' : 'Active' }}</dd>
                    </div>
                </dl>
            </article>
        @empty
            <p>No accounts match your search.</p>
        @endforelse
    </div>

    <a class="mt-8 inline-block text-sm underline" href="{{ route('admin.index') }}">Back to admin</a>
</section>
@endsection
