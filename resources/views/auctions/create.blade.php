@extends('layouts.app')

@section('title', 'Create Auction')

@section('content')
<form method="POST" action="{{ route('auctions.store') }}" class="form" data-disable-on-submit>
    @csrf
    <h1 class="flex justify-center">Create Auction</h1>

    <x-input name="title" label="Title" required maxlength="255" />
    <x-textarea name="description" label="Description" required />
    <x-input name="end_date" label="Ends at" type="datetime-local" required />
    <x-input name="start_price" label="Starting price (€)" type="number" step="0.01" min="0.01" required />
    <x-input name="min_increment" label="Minimum increment (€)" type="number" step="0.01" min="0.01" required />
    <x-input name="reserve_price" label="Reserve price (€, optional)" type="number" step="0.01" min="0.01" />
    <x-input name="buy_now_price" label="Buy now price (€, optional)" type="number" step="0.01" min="0.01" />

    <x-input name="item_name" label="Item name" required maxlength="255" />
    <x-textarea name="item_description" label="Item description" required />
    <x-select name="condition" label="Condition" :options="['new' => 'New', 'used' => 'Used', 'refurbished' => 'Refurbished']" required />
    <x-select name="id_category" label="Category" :options="$category" required />

    <button type="submit" class="btn">Create auction</button>
</form>
@endsection
