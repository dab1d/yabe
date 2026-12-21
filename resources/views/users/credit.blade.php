@extends('layouts.app')

@section('title', 'My credit')

@section('content')
<section class="mx-auto max-w-md px-4 py-10">
    <h1 class="text-3xl">My credit</h1>

    <div class="mt-6 rounded-lg border border-neutral-200 p-6 text-center">
        <h2 class="text-sm font-medium uppercase tracking-wide text-neutral-500">Current balance</h2>
        <p class="mt-2 font-serif text-4xl font-semibold text-neutral-900">
            {{ number_format((float) $user->authenticatedUser->credit_balance, 2) }}€
        </p>
    </div>

    <form method="POST" action="{{ route('users.deposits.store', $user) }}" class="form mt-6 w-full max-w-none" aria-labelledby="deposit-title">
        @csrf
        <h2 id="deposit-title" class="mb-2 text-xl">Add credit</h2>

        <x-input name="amount" label="Amount (€)" type="number" placeholder="e.g. 50.00"
                 hint="Minimum 0.01€." required min="0.01" max="9999999999.99" step="0.01" inputmode="decimal"
                 help="Credit guarantees your bids: when you bid, the amount is reserved from your balance. If you are outbid, the reserved amount becomes available again." />

        <button type="submit" class="btn mt-2">Add Credit</button>
    </form>
</section>
@endsection
