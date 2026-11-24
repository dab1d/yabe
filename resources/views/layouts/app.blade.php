<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', config('app.name', 'Laravel'))</title>

        <!-- Styles -->
        {{-- Tailwind: gerado com `npm run build` (Tailwind CLI) a partir de resources/css/app.css --}}
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
        @stack('styles')

        <!-- Scripts -->
        <script src="{{ asset('js/app.js') }}" defer></script>
        @stack('scripts')
    </head>
    <body>
        <main>
            <header class="flex items-center justify-between px-6 py-4 text-sm">
                <a href="{{ route('home') }}" class="font-serif text-xl">yabe²</a>
                <nav class="flex gap-6">
                    <span>Auctions</span>      {{-- US35 --}}
                    <span>Search</span>        {{-- US37 --}}
                    @auth
                        @can('sell')
                            <a href="{{ route('auctions.create') }}">Create Auction</a>
                            <a href="{{ route('auctions.myAuctions') }}">My auctions</a>   {{-- US40 --}}
                        @endcan
                        <span>My auctions</span>   {{-- US40 --}}
                        <a href="{{ route('users.show', Auth::id()) }}">Profile</a>        {{-- US08 --}}
                    @endauth
                    @guest
                        <a href="{{ route('login') }}">Sign in</a>       {{-- US02 --}}
                        <a href="{{ route('register') }}">Sign up</a>    {{-- US01 --}}
                    @endguest
                </nav>
                @auth
                    {{-- Logout uses POST with a CSRF token, so other sites cannot log users out --}}
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Logout</button>
                    </form>
                    <span>{{ Auth::user()->name }}</span>
                @endauth
            </header>

            <section id="content">
                {{-- Flash message set on redirect (e.g., ->withSuccess('...')) --}}
                @if (session('success'))
                    <p class="success" role="status">{{ session('success') }}</p>
                @endif

                @yield('content')
            </section>
        </main>
    </body>
</html>
