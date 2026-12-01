<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin Panel') - PUP Lopez Van Transport</title>

    <!-- Vite Styles & Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="flex flex-col min-h-full font-sans text-slate-800 antialiased bg-slate-100">
    <!-- Admin Navigation Header -->
    <header class="no-print bg-slate-900 border-b border-slate-800 text-white sticky top-0 z-50 shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center space-x-8">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center space-x-2.5 font-bold text-white text-base">
                        <span class="w-8 h-8 rounded-lg bg-amber-500 flex items-center justify-center text-white text-sm">
                            ⚙️
                        </span>
                        <span>Lopez Van Admin</span>
                    </a>

                    <nav class="hidden md:flex items-center space-x-4">
                        <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('admin.dashboard') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }} transition">
                            Dashboard
                        </a>
                        <a href="{{ route('admin.stops.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('admin.stops.*') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }} transition">
                            Stops
                        </a>
                        <a href="{{ route('admin.trips.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('admin.trips.*') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }} transition">
                            Trips &amp; Schedules
                        </a>
                        <a href="{{ route('admin.reservations.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('admin.reservations.*') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }} transition">
                            Boarding Lists
                        </a>
                    </nav>
                </div>

                <div class="flex items-center space-x-3">
                    <a href="{{ route('home') }}" target="_blank" class="hidden sm:inline-flex items-center text-xs text-slate-400 hover:text-white px-2 py-1 rounded">
                        View Student Site &rarr;
                    </a>

                    <div class="hidden md:flex items-center space-x-2 pl-3 border-l border-slate-700">
                        <span class="text-xs text-slate-300">{{ Auth::user()->name }}</span>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="text-xs bg-slate-800 hover:bg-slate-700 text-slate-200 px-3 py-1.5 rounded-lg border border-slate-700 transition cursor-pointer">
                                Logout
                            </button>
                        </form>
                    </div>

                    <!-- Mobile menu toggle -->
                    <button
                        type="button"
                        onclick="document.getElementById('admin-mobile-menu').classList.toggle('hidden')"
                        aria-label="Toggle admin navigation"
                        class="md:hidden p-2 rounded-lg text-slate-300 hover:text-white hover:bg-slate-800 focus:outline-hidden"
                    >
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Admin Mobile Menu -->
        <div id="admin-mobile-menu" class="hidden md:hidden border-t border-slate-800 bg-slate-900 px-4 pt-2 pb-4 space-y-1">
            <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.dashboard') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                Dashboard
            </a>
            <a href="{{ route('admin.stops.index') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.stops.*') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                Stops
            </a>
            <a href="{{ route('admin.trips.index') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.trips.*') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                Trips &amp; Schedules
            </a>
            <a href="{{ route('admin.reservations.index') }}" class="block px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('admin.reservations.*') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:bg-slate-800/60 hover:text-white' }}">
                Boarding Lists
            </a>
            <a href="{{ route('home') }}" target="_blank" class="block px-3 py-2 rounded-lg text-sm font-medium text-slate-400 hover:bg-slate-800/60 hover:text-white">
                View Student Site &rarr;
            </a>
            <div class="pt-2 mt-2 border-t border-slate-800 flex items-center justify-between px-3">
                <span class="text-xs text-slate-400">{{ Auth::user()->name }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="text-xs bg-slate-800 hover:bg-slate-700 text-slate-200 px-3 py-1.5 rounded-lg border border-slate-700 transition cursor-pointer">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Main Content Body -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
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
                <div class="font-medium text-sm mb-1">Please fix the following errors:</div>
                <ul class="list-disc list-inside text-sm space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>
