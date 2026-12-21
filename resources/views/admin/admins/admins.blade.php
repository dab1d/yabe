@extends('layouts.app')

@section('title', 'Manage admins')

@section('content')
<section class="mx-auto max-w-5xl px-4 py-10">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl">Manage admins</h1>
        <a class="underline" href="{{ route('admin.index') }}">Back to admin</a>
    </div>

    <p class="mt-2 text-neutral-600">Select an administrator to view and manage their permissions.</p>

    <div class="mt-4 grid gap-4">
        @forelse ($admins as $user)
            <article class="flex flex-wrap items-center justify-between gap-4 border-b border-neutral-200 pb-4">
                <div>
                    <h2 class="text-xl">
                        <a class="underline" href="{{ route('admin.admins.show', $user) }}">{{ $user->name }}</a>
                    </h2>
                    <p class="text-sm text-neutral-600">{{ $user->email }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <a class="btn-secondary" href="{{ route('admin.admins.show', $user) }}">Manage</a>
                    @if (auth()->id() !== $user->id)
                        <form method="POST" action="{{ route('admin.admins.demote', $user) }}"
                              onsubmit="return confirm('Demote this administrator to a regular user?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn-danger" type="submit">Demote to user</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p>No administrators found.</p>
        @endforelse
    </div>
</section>
@endsection
