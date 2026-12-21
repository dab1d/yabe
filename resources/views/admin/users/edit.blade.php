@extends('layouts.app')

@section('title', 'Edit account')

@section('content')
<div class="mx-auto flex max-w-2xl flex-col gap-8 px-4 py-10">
    <header class="flex flex-col items-center gap-2 text-center">
        <h1 class="text-3xl">Edit account</h1>
        <a href="{{ route('admin.users.show', $user) }}" class="text-sm underline">Back to account details</a>
    </header>

    {{-- US20 / R506: the password is not here; the user changes or recovers it (US05, US12) --}}
    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="form mt-0 w-full max-w-none" data-disable-on-submit>
        @csrf
        @method('PUT')

        <x-input name="name" label="Name" :value="$user->name" placeholder="Full name" required maxlength="250" autocomplete="off" />
        <x-input name="email" label="E-mail" type="email" :value="$user->email" placeholder="user@example.com" required maxlength="250" inputmode="email" autocomplete="off" />

        <button type="submit" class="btn mt-2">Save changes</button>
    </form>
</div>
@endsection
