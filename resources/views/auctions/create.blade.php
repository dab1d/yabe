@extends('layouts.app')

@section('title', 'Create Auction')

@section('content')
<form method="POST" action="{{ route('auctions.store') }}" class="form" enctype="multipart/form-data" data-disable-on-submit>
    @csrf
    <h1 class="flex justify-center">Create Auction</h1>

    @include('auctions.form', ['auction' => null])

    <button type="submit" class="btn">Create auction</button>
</form>
@endsection
