@extends('layouts.app')

@section('title', 'Find users')

@section('content')
<section class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="text-3xl">Find users</h1>
    <p class="mt-2 text-neutral-600">Search accounts by name or e-mail.</p>

    @if (session('success'))
        <p class="mt-4 text-sm text-green-700" role="status">{{ session('success') }}</p>
    @endif

    @error('delete_account')
        <p class="mt-4 text-sm text-red-700" role="alert">{{ $message }}</p>
    @enderror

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
                <div class="flex items-center gap-2">
                    @if ($user->admin_exists)
                        <a class="btn-secondary" href="{{ route('admin.admins.show', $user) }}">Manage</a>
                    @elseif ($user->authenticated_user_exists)
                        <a class="btn-secondary" href="{{ route('admin.users.show', $user) }}">Manage</a>
                    @endif
                    @if ($user->authenticated_user_exists && ! $user->isAnonymized())
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete this account? This action cannot be undone.')">
                            @csrf
                            @method('DELETE')
                            @if ($q !== null)
                                <input type="hidden" name="q" value="{{ $q }}">
                            @endif
                            <button class="btn-danger" type="submit">Delete account</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p>No accounts match your search.</p>
        @endforelse
    </div>

    <a class="mt-8 inline-block text-sm underline" href="{{ route('admin.index') }}">Back to admin</a>
</section>
@endsection
