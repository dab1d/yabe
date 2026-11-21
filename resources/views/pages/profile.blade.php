@extends('layouts.app')

@section('title', $user->name . ' — Profile')

@section('content')
<section class="mx-auto max-w-6xl px-4 py-10">
    <div class="flex flex-col items-center gap-6">

        {{-- Avatar --}}
        @if ($user->profile_picture)
            <img src="{{ asset($user->profile_picture) }}" alt="{{ $user->name }}"
                 class="size-32 rounded-full object-cover">
        @else
            <div class="size-32 rounded-full bg-gray-200 flex items-center justify-center font-serif text-4xl font-semibold text-gray-500 select-none"
                 aria-hidden="true">
                {{ strtoupper(mb_substr($user->name, 0, 1)) }}
            </div>
        @endif

        {{-- Name --}}
        <h1 class="text-3xl">{{ $user->name }}</h1>

        {{-- Status badges (BR09: deleted users are anonymised and blocked) --}}
        @if ($user->is_blocked)
            @if ($user->name === 'Deleted user')
                <span class="inline-block rounded-full bg-gray-100 px-3 py-1 text-xs font-medium uppercase tracking-wide text-gray-500">Deleted account</span>
            @else
                <span class="inline-block rounded-full bg-red-100 px-3 py-1 text-xs font-medium uppercase tracking-wide text-red-800">Blocked</span>
            @endif
        @endif

        {{-- Member since --}}
        <p class="text-sm text-gray-500">
            Member since {{ $user->created_at->format('F Y') }}
        </p>

        {{-- Private info (owner only) --}}
        @if ($isOwner)
            <div class="mt-6 w-full max-w-md border border-gray-200 rounded-lg p-6">
                <h2 class="text-xl mb-4">Account details</h2>

                <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2">
                    <dt class="font-medium text-gray-500">Email</dt>
                    <dd class="text-gray-900">{{ $user->email }}</dd>

                    @if ($user->authenticatedUser)
                        <dt class="font-medium text-gray-500">Credit balance</dt>
                        <dd class="text-gray-900">{{ number_format($user->authenticatedUser->credit_balance, 2) }}€</dd>
                    @endif
                </dl>
            </div>
        @endif

    </div>
</section>
@endsection
