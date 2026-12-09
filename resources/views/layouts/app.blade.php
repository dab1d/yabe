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
    <body class="flex min-h-screen flex-col">
        <header class="flex flex-wrap items-center justify-between gap-4 px-6 py-4 text-sm">
            <a href="{{ route('home') }}" class="font-serif text-xl">yabe²</a>
            <nav class="flex flex-wrap gap-x-6 gap-y-2 [&_a]:hover:underline">
                <a href="{{ route('home') }}#auctions">Auctions</a>      {{-- US35 --}}
                <a href="{{ route('about') }}">About</a>        {{-- US29 --}}
                <a href="{{ route('home') }}#q">Search</a>        {{-- US37 --}}
                @auth
                    @can('create', App\Models\Auction::class)
                        <a href="{{ route('auctions.create') }}">Create Auction</a>
                        <a href="{{ route('auctions.myAuctions', Auth::id()) }}">My auctions</a>   {{-- US40 --}}
                        <a href="{{ route('users.followedAuctions', Auth::id()) }}">Following</a>   {{-- US42 --}}
                    @endcan
                    @can('viewBids', Auth::user())
                        <a href="{{ route('users.bids', Auth::id()) }}">My bids</a>
                    @endcan
                    <a href="{{ route('users.notifications', Auth::id()) }}">Notifications</a>   {{-- US32 --}}
                    <a href="{{ route('users.show', Auth::id()) }}">Profile</a>        {{-- US08 --}}
                    @can('admin', App\Models\User::class)
                        <a href="{{ route('admin.index') }}">Admin</a>      {{-- M05 --}}
                    @endcan
                @endauth
                @guest
                    <a href="{{ route('login') }}">Sign in</a>       {{-- US02 --}}
                    <a href="{{ route('register') }}">Sign up</a>    {{-- US01 --}}
                @endguest
            </nav>
            @auth
                {{-- One flex item, so the name and Logout stay together when the header wraps --}}
                <div class="flex items-center gap-4">
                    <span>{{ Auth::user()->name }}</span>
                    {{-- Logout uses POST with a CSRF token, so other sites cannot log users out --}}
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="hover:underline">Logout</button>
                    </form>
                </div>
            @endauth
        </header>

        <main class="flex-1">
            <section id="content">
                {{-- Flash message set on redirect (e.g., ->withSuccess('...')) --}}
                @if (session('success'))
                    <p class="success" role="status">{{ session('success') }}</p>
                @endif

                @yield('content')
            </section>
        </main>
        <footer class="px-6 py-4 text-center text-sm">
            <nav class="flex justify-center py-6 gap-6">
                <a href="{{route('login')}}" class="hover:underline">FAQ</a>
                <a href="{{ route('contacts') }}" class="hover:underline">Contact Us</a>    {{-- US31 --}}
                <a href="{{ route('features') }}" class="hover:underline">Main Features</a>
            </nav>
            <p> © Yabe² Auction Platform</p>
        </footer>
    </body>
</html>
