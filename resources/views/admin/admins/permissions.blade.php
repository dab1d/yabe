@extends('layouts.app')

@section('title', 'Admin permissions')

@section('content')
<section class="mx-auto max-w-3xl px-4 py-10">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl">Admin permissions</h1>
        <a class="underline" href="{{ route('admin.admins.index') }}">Back to admins</a>
    </div>

    @if (session('success'))
        <p class="mt-4 text-sm text-green-700" role="status">{{ session('success') }}</p>
    @endif

    @if ($errors->any())
        <div class="mt-4 text-sm text-red-600" role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mt-6 rounded-lg border border-neutral-200 p-5">
        <h2 class="text-xl">{{ $target->name }}</h2>
        <p class="text-sm text-neutral-600">{{ $target->email }}</p>
        <dl class="mt-4 flex flex-wrap gap-4 text-sm">
            <div>
                <dt class="inline font-semibold">Role:</dt>
                <dd class="inline">Administrator</dd>
            </div>
            <div>
                <dt class="inline font-semibold">Status:</dt>
                <dd class="inline">{{ $target->is_blocked ? 'Blocked' : 'Active' }}</dd>
            </div>
        </dl>
    </div>

    @if ($canEdit)
        <p class="mt-6 text-neutral-600">
            Choose what {{ $target->name }} ({{ $target->email }}) is allowed to do.
        </p>

        <form method="POST" action="{{ route('admin.admins.update', $target) }}" class="mt-6 space-y-4">
            @csrf
            @method('PUT')

            @foreach ($permissions as $value => $label)
                <label class="flex items-center gap-2">
                    <input type="checkbox"
                           name="permissions[]"
                           value="{{ $value }}"
                           @checked(in_array($value, old('permissions', $assigned), true))>
                    <span>{{ $label }}</span>
                </label>
            @endforeach

            <button class="btn mt-6" type="submit">Save permissions</button>
        </form>

        <form method="POST" action="{{ route('admin.admins.demote', $target) }}" class="mt-6"
              onsubmit="return confirm('Demote this administrator to a regular user?')">
            @csrf
            @method('DELETE')
            <button class="btn-danger" type="submit">Demote to user</button>
        </form>
    @else
        <p class="mt-6 text-sm text-neutral-600" role="status">You cannot change your own permissions.</p>

        <ul class="mt-4 list-disc pl-6">
            @forelse ($assigned as $permission)
                <li>{{ $permissions[$permission] ?? $permission }}</li>
            @empty
                <li>No permissions assigned.</li>
            @endforelse
        </ul>
    @endif
</section>
@endsection
