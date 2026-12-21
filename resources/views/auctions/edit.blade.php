@extends('layouts.app')

@section('title', 'Edit Auction')

@section('content')
    <form method="POST" action="{{ route('auctions.update',$auction) }}" enctype="multipart/form-data" class="form" data-disable-on-submit>
        @csrf
        @method('PUT')
        <h1 class="flex justify-center">Edit Auction</h1>

        @include('auctions.form')

        @include('auctions.photos', ['images' => $auction->item->images])

        <button type="submit" class="btn">Save Changes</button>
    </form>

    {{-- US58 / R212: drafts are only visible to the owner until they are published --}}
    @can('changeStatus', $auction)
        <form method="POST" action="{{ route('auctions.status', $auction) }}" class="form" data-disable-on-submit>
            @csrf
            @method('PATCH')
            <p>Status: <strong>{{ ucfirst($auction->status) }}</strong></p>
            @if ($auction->status === 'draft')
                <input type="hidden" name="status" value="active">
                <button type="submit" class="btn">Publish auction</button>
            @else
                <input type="hidden" name="status" value="draft">
                <button type="submit" class="btn-secondary">Move to draft</button>
            @endif
            @error('status')
                <p class="error" role="alert">{{ $message }}</p>
            @enderror
        </form>
    @endcan
@endsection
