<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'PUP Lopez Van Transport Map & Reservations')</title>

    <!-- Vite Styles & Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="flex flex-col min-h-full font-sans text-slate-800 antialiased bg-slate-50">
    <!-- Navigation -->
    <header class="no-print bg-white border-b border-slate-200 sticky top-0 z-50 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="{{ route('home') }}" class="flex items-center space-x-3 text-slate-900 group">
                        <div class="w-10 h-10 rounded-xl bg-amber-500 flex items-center justify-center text-white font-bold text-lg shadow-sm group-hover:bg-amber-600 transition">
                            🚐
                        </div>
                        <div>
                            <span class="font-bold text-base sm:text-lg leading-tight block text-slate-900">PUP Lopez Van Transport</span>
                            <span class="text-xs text-slate-500 font-medium block">Commuter Map &amp; Reservation System</span>
                        </div>
                    </a>
                </div>

                <nav class="hidden md:flex items-center space-x-6">
                    <a href="{{ route('home') }}" class="text-sm font-medium {{ request()->routeIs('home') ? 'text-amber-600 font-semibold' : 'text-slate-600 hover:text-slate-900' }} transition">
                        Home
                    </a>
                    <a href="{{ route('map') }}" class="text-sm font-medium {{ request()->routeIs('map') || request()->routeIs('stops.*') ? 'text-amber-600 font-semibold' : 'text-slate-600 hover:text-slate-900' }} transition">
                        Map &amp; Stops
                    </a>
                    <a href="{{ route('search') }}" class="text-sm font-medium {{ request()->routeIs('search') ? 'text-amber-600 font-semibold' : 'text-slate-600 hover:text-slate-900' }} transition">
                        Search Trips
                    </a>

                    @auth
                        @if (! auth()->user()->isAdmin())
                            <a href="{{ route('reservations.my') }}" class="text-sm font-medium {{ request()->routeIs('reservations.*') ? 'text-amber-600 font-semibold' : 'text-slate-600 hover:text-slate-900' }} transition">
                                My Reservations
                            </a>
                        @endif

                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium {{ request()->routeIs('admin.*') ? 'text-amber-600 font-semibold' : 'text-slate-600 hover:text-slate-900' }} transition">
                                Admin Dashboard
                            </a>
                        @endif

                        <div class="flex items-center space-x-3 pl-4 border-l border-slate-200">
                            <span class="text-xs font-semibold text-slate-600 max-w-[10rem] truncate">{{ auth()->user()->name }}</span>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="text-xs font-semibold text-slate-600 hover:text-slate-900 transition">
                                    Log Out
                                </button>
                            </form>
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center px-3.5 py-1.5 rounded-lg bg-amber-500 text-white text-xs font-semibold hover:bg-amber-600 transition shadow-xs">
                            Log In
                        </a>
                    @endauth
                </nav>

                <!-- Mobile menu button -->
                <div class="flex items-center md:hidden">
                    <button type="button" onclick="document.getElementById('mobile-menu').classList.toggle('hidden')" aria-label="Toggle navigation menu" class="p-2 rounded-md text-slate-500 hover:text-slate-700 hover:bg-slate-100 focus:outline-hidden">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile menu -->
        <div id="mobile-menu" class="hidden md:hidden border-t border-slate-200 bg-white px-4 pt-2 pb-4 space-y-1">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('home') ? 'bg-amber-50 text-amber-700 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}">
                Home
            </a>
            <a href="{{ route('map') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('map') || request()->routeIs('stops.*') ? 'bg-amber-50 text-amber-700 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}">
                Map &amp; Stops
            </a>
            <a href="{{ route('search') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('search') ? 'bg-amber-50 text-amber-700 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}">
                Search Trips
            </a>

            @auth
                @if (! auth()->user()->isAdmin())
                    <a href="{{ route('reservations.my') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('reservations.*') ? 'bg-amber-50 text-amber-700 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}">
                        My Reservations
                    </a>
                @endif

                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('admin.*') ? 'bg-amber-50 text-amber-700 font-semibold' : 'text-slate-700 hover:bg-slate-50' }}">
                        Admin Dashboard
                    </a>
                @endif

                <div class="pt-2 mt-2 border-t border-slate-200 flex items-center justify-between px-3">
                    <span class="text-xs font-semibold text-slate-600">{{ auth()->user()->name }}</span>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="text-xs font-semibold text-slate-600 hover:text-slate-900 transition">
                            Log Out
                        </button>
                    </form>
                </div>
            @else
                <a href="{{ route('login') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold bg-amber-500 text-white text-center hover:bg-amber-600">
                    Log In
                </a>
            @endauth
        </div>
    </header>

    <!-- Flash Notifications -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @if (session('success'))
            <div class="no-print mb-6 rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-emerald-800 flex items-start space-x-3 shadow-xs">
                <svg class="h-5 w-5 text-emerald-500 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-sm font-medium">{{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="no-print mb-6 rounded-xl bg-rose-50 border border-rose-200 p-4 text-rose-800 flex items-start space-x-3 shadow-xs">
                <svg class="h-5 w-5 text-rose-500 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-sm font-medium">{{ session('error') }}</div>
            </div>
        @endif

        @if ($errors->any())
            <div class="no-print mb-6 rounded-xl bg-rose-50 border border-rose-200 p-4 text-rose-800 shadow-xs">
                <div class="font-medium text-sm mb-1">Please fix the following:</div>
                <ul class="list-disc list-inside text-sm space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="no-print bg-white border-t border-slate-200 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
            <div class="flex flex-col md:flex-row items-center justify-between text-xs text-slate-500 space-y-3 md:space-y-0">
                <div>
                    PUP Lopez Van Transport Reservation System &bull; Lopez, Quezon, Philippines
                </div>
                <div class="text-center md:text-right">
                    Map data &copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noreferrer" class="underline hover:text-slate-700">OpenStreetMap contributors</a>
                    <span class="mx-1">&bull;</span>
                    Sample Demonstration Data
                </div>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
