<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- Public Reverb settings for the real-time auction and notification WebSockets --}}
        <meta name="reverb-key" content="{{ config('broadcasting.connections.reverb.key') }}">
        <meta name="reverb-port" content="{{ config('broadcasting.reverb_client.port') }}">
        @auth
            <meta name="reverb-user" content="{{ Auth::id() }}">
            <meta name="notifications-url" content="{{ route('users.notifications', Auth::id()) }}">
        @endauth

        <title>@yield('title', config('app.name', 'Laravel'))</title>

        {{-- Open Graph: the title and summary shown when a page is shared --}}
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="yabe²">
        <meta property="og:title" content="@yield('title', config('app.name', 'Laravel'))">
        {{-- auction pages share their own photo (see auctions/show) --}}
        <meta property="og:image" content="@yield('og_image', asset('images/og-default.png'))">
        <meta property="og:description" content="Online auctions: browse, bid in real time and sell your items on yabe².">

        <!-- Styles -->
        {{-- Tailwind: gerado com `npm run build` (Tailwind CLI) a partir de resources/css/app.css --}}
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
        @stack('styles')

        <!-- Scripts -->
        <script src="{{ asset('js/pusher.min.js') }}" defer></script>
        {{-- app.min.js is built from app.js by npm run build --}}
        <script src="{{ asset('js/app.min.js') }}" defer></script>
        @stack('scripts')
    </head>
    <body class="flex min-h-screen flex-col">
        <a href="#content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-10 focus:bg-white focus:px-4 focus:py-2">Skip to content</a>
        <header class="flex flex-wrap items-center justify-between gap-4 px-6 py-4 text-sm">
            <a href="{{ route('home') }}" class="font-serif text-xl">yabe²</a>
            <nav class="flex flex-wrap gap-x-6 gap-y-2 [&_a]:hover:underline">
                <a href="{{ route('auctions') }}">Auctions</a>
                @auth
                    @can('create', App\Models\Auction::class)
                        <a href="{{ route('auctions.create') }}">Create Auction</a>
                        <a href="{{ route('users.followedAuctions', Auth::id()) }}">Following</a>   {{-- US42 --}}
                        <a href="{{ route('auctions.myAuctions', Auth::id()) }}">My auctions</a>   {{-- US40 --}}
                    @endcan
                    @can('viewBids', Auth::user())
                        <a href="{{ route('users.bids', Auth::id()) }}">My bids</a>
                    @endcan
                    <a href="{{ route('users.notifications', Auth::id()) }}" class="flex items-center gap-1">
                        Notifications
                        <span id="notification-badge" data-count="{{ $unreadNotifications }}" @if ($unreadNotifications === 0) hidden @endif class="badge">{{ $unreadNotifications }}</span>
                    </a>   {{-- US32, US48 --}}
                    @can('admin', App\Models\User::class)
                        <a href="{{ route('admin.index') }}">Admin Area</a>      {{-- M05 --}}
                    @endcan
                @endauth{{-- US29 --}}
                @guest
                    <a href="{{ route('about') }}">About</a>
                    <a href="{{ route('login') }}">Sign in</a>       {{-- US02 --}}
                    <a href="{{ route('register') }}">Sign up</a>    {{-- US01 --}}
                @endguest
            </nav>
            @auth
                {{-- One flex item, so the name and Logout stay together --}}
                <div class="flex items-center gap-4">
                    @can('deposit', Auth::user())
                        @php($credit = Auth::user()->authenticatedUser)
                        <a href="{{ route('users.credit', Auth::id()) }}" class="hover:underline">
                            @if ($credit->reserved_balance > 0)
                                <span class="text-neutral-600">
                                    <span class="sr-only">Total balance:</span>
                                    ({{ number_format((float) $credit->credit_balance, 2) }} €)
                                </span>
                            @endif
                            <span class="text-neutral-900">
                                <span class="sr-only">Available balance:</span>
                                {{ number_format($credit->availableBalance(), 2) }} €
                            </span>
                        </a>
                    @endcan
                    <a href="{{ route('users.show', Auth::id()) }}" class="hover:underline">{{ Auth::user()->name }}</a>   {{-- US08 --}}
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="hover:underline">Logout</button>
                    </form>
                </div>
            @endauth
        </header>

        <main class="flex-1">
            {{-- Categories stay still until the user scrolls the list. --}}
            <nav aria-label="Categories" class="overflow-x-auto overscroll-x-contain py-4">
                <div class="flex w-max min-w-full justify-center gap-7 px-6">
                    @foreach($categories as $category)
                        <a href="{{ route('home', ['category' => $category->id]) }}#auctions"
                           @class(['shrink-0 rounded-md px-4 py-2 text-neutral-900 hover:underline', ['bg-accent-1/40', 'bg-accent-2/40', 'bg-accent-3/40'][$loop->index % 3]])>
                            {{ $category->name }}
                        </a>
                    @endforeach
                </div>
            </nav>
            <div id="content">
                {{-- Flash message set on redirect (e.g., ->withSuccess('...')) --}}
                @if (session('success'))
                    <p class="success" role="status">{{ session('success') }}</p>
                @endif
                {{-- Filled by app.js when a background update (bids, notifications) fails --}}
                <p id="ajax-error" class="error" aria-live="assertive" hidden></p>

                @yield('content')
            </div>
        </main>
        <footer class="px-6 py-4 text-center text-sm">
            <nav class="flex justify-center py-6 gap-6">
                <a href="{{ route('about') }}">About</a>
                <a href="{{ route('contacts') }}" class="hover:underline">Contact Us</a>    {{-- US31 --}}
                <a href="{{ route('features') }}" class="hover:underline">Main Features</a>
            </nav>
            <p> © Yabe² Auction Platform</p>
        </footer>
    </body>
</html>
