@extends('layouts.app')

@section('title', 'Create Auction')

@section('content')
<form method="POST" action="{{ route('auctions.store') }}" enctype="multipart/form-data" class="form" data-disable-on-submit>
    @csrf
    <h1 class="flex justify-center">Create Auction</h1>

    @include('auctions.form', ['auction' => null])

    @include('auctions.photos', ['images' => collect()])

    <button type="submit" class="btn">Create auction</button>
</form>
@endsection
