@extends('layouts.app')

@section('title', 'Manage users')

@section('content')
<section class="mx-auto max-w-5xl px-4 py-10">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl">Manage users</h1>
        <a class="underline" href="{{ route('admin.index') }}">Back to admin</a>
    </div>

    @error('delete_account')
        <p class="mt-4 text-sm text-red-700" role="alert">{{ $message }}</p>
    @enderror

    @if ($users->isEmpty())
        <p class="mt-6 text-neutral-600">There are no member accounts to manage.</p>
    @else
        <div class="mt-6 space-y-3">
            @foreach ($users as $user)
                <article class="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-neutral-200 p-4">
                    <div>
                        <h2 class="text-lg">{{ $user->name }}</h2>
                        <p class="text-sm text-neutral-600">{{ $user->email }}</p>
                    </div>
                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete this account? This action cannot be undone.')">
                        @csrf
                        @method('DELETE')
                        <button class="btn-danger" type="submit">Delete account</button>
                    </form>
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $users->links() }}</div>
    @endif
</section>
@endsection
