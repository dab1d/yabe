<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @auth
            {{-- US48: public Reverb key and port for the notification WebSocket --}}
            <meta name="reverb-key" content="{{ config('broadcasting.connections.reverb.key') }}">
            <meta name="reverb-port" content="{{ config('broadcasting.reverb_client.port') }}">
            <meta name="reverb-user" content="{{ Auth::id() }}">
            <meta name="notifications-url" content="{{ route('users.notifications', Auth::id()) }}">
        @endauth

        <title>@yield('title', config('app.name', 'Laravel'))</title>

        <!-- Styles -->
        {{-- Tailwind: gerado com `npm run build` (Tailwind CLI) a partir de resources/css/app.css --}}
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
        @stack('styles')

        <!-- Scripts -->
        <script src="{{ asset('js/pusher.min.js') }}" defer></script>
        <script src="{{ asset('js/app.js') }}" defer></script>
        @stack('scripts')
    </head>
    <body class="flex min-h-screen flex-col">
        <header class="flex flex-wrap items-center justify-between gap-4 px-6 py-4 text-sm">
            <a href="{{ route('home') }}" class="font-serif text-xl">yabe²</a>
            <nav class="flex flex-wrap gap-x-6 gap-y-2 [&_a]:hover:underline">
                        <a href="{{ route('auctions.view') }}">Auctions</a>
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
            {{-- Category marquee: 4 copies so half the track is always wider than the screen; the track slides -50% and loops.
                 Copies 2-4 are aria-hidden/untabbable so screen readers and the keyboard see each category once. --}}
            <nav aria-label="Categories" class="marquee overflow-hidden py-4">
                <div class="marquee-track flex w-max">
                    @foreach ([false, true, true, true] as $isCopy)
                        @foreach($categories as $category)
                            {{-- mr-7, not gap: keeps the two halves equal so the loop doesn't jump --}}
                            <a href="{{ route('home', ['category' => $category->id]) }}#auctions" @if ($isCopy) aria-hidden="true" tabindex="-1" @endif
                               @class(['mr-7 shrink-0 rounded-md px-4 py-2 text-neutral-900 hover:underline', ['bg-accent-1/40', 'bg-accent-2/40', 'bg-accent-3/40'][$loop->index % 3]])>
                                {{ $category->name }}
                            </a>
                        @endforeach
                    @endforeach
                </div>
            </nav>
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
                <a href="{{ route('about') }}">About</a>
                <a href="{{ route('contacts') }}" class="hover:underline">Contact Us</a>    {{-- US31 --}}
                <a href="{{ route('features') }}" class="hover:underline">Main Features</a>
            </nav>
            <p> © Yabe² Auction Platform</p>
        </footer>
    </body>
</html>
