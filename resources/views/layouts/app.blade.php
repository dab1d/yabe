<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Laravel'))</title>

        <!-- Styles -->
        {{-- Tailwind: gerado com `npm run build` para public/build (nunca npm run dev na imagem) --}}
        @vite('resources/css/app.css')
        @stack('styles')

        <!-- Scripts -->
        <script src="{{ asset('js/app.js') }}" defer></script>
        @stack('scripts')
    </head>
    <body>
        <main>
            <header class="flex items-center justify-between px-6 py-4 text-sm">
                <a href="{{ route('home') }}" class="font-serif text-xl">yabe²</a>

                @auth
                    <a class="button" href="{{ url('/logout') }}"> Logout </a> <span>{{ Auth::user()->name }}</span>
                @endauth
            </header>

            <section id="content">
                @yield('content')
            </section>
        </main>
    </body>
</html>