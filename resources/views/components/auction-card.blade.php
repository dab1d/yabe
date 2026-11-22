{{-- Cartão de leilão reutilizável: <x-auction-card title="..." price="..." ends="..." color="bg-..." href="..." /> --}}
{{-- href torna-se então opcional: passar a rota de detalhe do leilão quando existir. --}}
@props(['title', 'price', 'ends', 'color' => 'bg-amber-300', 'href' => null])

<article class="flex flex-col items-center gap-2">
    <div class="size-40 rounded-3xl {{ $color }}"></div>
    <h3 class="text-sm">
        @if ($href)
            <a href="{{ $href }}" class="hover:underline">{{ $title }}</a>
        @else
            {{ $title }}
        @endif
    </h3>
    <p class="text-xs text-neutral-600">{{ $price }} · {{ $ends }}</p>
</article>
