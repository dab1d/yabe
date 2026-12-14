@extends('layouts.app')

@section('title', 'Admin')

{{-- Entry points of the admin area (EAP M05). --}}
@section('content')
<section class="mx-auto max-w-5xl px-4 py-10">
    <h1 class="text-3xl">Admin</h1>
    <p class="mt-2 text-neutral-600">Manage the platform's users and auctions.</p>

    <h2 class="mt-10 text-xl">Users</h2>
    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {{-- US17–US23, US25 --}}
        <x-admin-card route="admin.users.index" title="Find users">
            Search accounts, then view, edit, block or delete them.
        </x-admin-card>
        {{-- US19 / US24 --}}
        <x-admin-card route="admin.users.create" title="Create account">
            Create a new user or administrator account.
        </x-admin-card>
        {{-- US25 --}}
        <x-admin-card route="admin.admins.index" title="Manage admins">
            View administrator accounts and their permissions.
        </x-admin-card>
    </div>

    <h2 class="mt-10 text-xl">Auctions</h2>
    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {{-- US59 --}}
        <x-admin-card route="admin.auctions.index" title="Manage auctions">
            Review auctions and stop the ones that break the rules.
        </x-admin-card>
    </div>

    <h2 class="mt-10 text-xl">Reports</h2>
    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-admin-card route="admin.reports.index" title="Review reports">
            Review user reports and resolve or dismiss them.
        </x-admin-card>
    </div>
</section>
@endsection
