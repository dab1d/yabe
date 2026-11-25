@extends('layouts.app')

@section('title', 'Edit Auction')

@section('content')
    <form method="POST" action="{{ route('auctions.update',$auction) }}" class="form" data-disable-on-submit>
        @csrf
        @method('PUT')
        <h1 class="flex justify-center">Edit Auction</h1>

        @include('auctions.form')

        <button type="submit" class="btn">Save Changes</button>
    </form>
@endsection
