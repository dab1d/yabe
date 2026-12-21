{{-- TR.02: shared body of the error pages ($code, $heading, $text) --}}
<section class="mx-auto flex max-w-xl flex-col items-center gap-4 px-4 py-10 text-center">
    <p class="font-serif text-5xl text-accent-1">{{ $code }}</p>
    <h1 class="text-3xl">{{ $heading }}</h1>
    <p class="text-neutral-600">{{ $text }}</p>
    <a href="{{ url('/') }}" class="btn mt-4">Back to the home page</a>
</section>
