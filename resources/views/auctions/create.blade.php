@extends('layouts.app')

@section('title', 'Create Auction')

@section('content')
<form method="POST" action="{{ route('auctions.store') }}" enctype="multipart/form-data" class="form" data-disable-on-submit>
    @csrf
    <h1 class="flex justify-center">Create Auction</h1>

    @include('auctions.form', ['auction' => null])

    <div>
        <label for="images">Photos (optional)</label>
        <input id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple
               aria-describedby="images-hint @if ($errors->has('images') || $errors->has('images.*')) images-error @endif">
        <p id="images-hint" class="text-sm text-neutral-600">Up to 6 photos. Max 2 MB per photo and 6 MB total. The first photo is the cover.</p>
        @if ($errors->has('images') || $errors->has('images.*'))
            <p id="images-error" class="error" role="alert">{{ $errors->first('images') ?: $errors->first('images.*') }}</p>
        @endif
    </div>

    <button type="submit" class="btn">Create auction</button>
</form>
@endsection
