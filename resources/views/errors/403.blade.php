@extends('layouts.app')

@section('title', 'Access denied')

@section('content')
    @include('errors.message', [
        'code' => 403,
        'heading' => 'Access denied',
        'text' => 'You do not have permission to do this.',
    ])
@endsection
