@extends('layouts.app')

@section('title', 'Admin')

@section('content')
<h1>Admin</h1>

{{-- Placeholder: each item becomes a link in the MR of its user story, once its route exists. --}}
<section aria-labelledby="admin-users-title">
    <h2 id="admin-users-title">Users</h2>
    <ul>
        <li>Search users (US17)</li>
        <li>View user details (US18)</li>
        <li>Create a user account (US19)</li>
        <li>Edit a user account (US20)</li>
        <li>Block / unblock a user (US21, US22)</li>
        <li>Delete a user account (US23)</li>
        <li>Create an admin account (US24)</li>
        <li>Manage admin permissions (US25)</li>
    </ul>
</section>

<section aria-labelledby="admin-auctions-title">
    <h2 id="admin-auctions-title">Auctions</h2>
    <ul>
        <li>Manage auctions (US59)</li>
    </ul>
</section>
@endsection
