@extends('layouts.app')

@section('title', 'Page not found')

@section('content')
    @include('errors.message', [
        'code' => 404,
        'heading' => 'Page not found',
        'text' => 'This page does not exist or is no longer available. Auctions in draft or stopped by an administrator are not public.',
    ])
@endsection
