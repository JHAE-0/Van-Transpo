<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Operator Panel') - PUP Lopez Van Transport</title>

    <!-- Vite Styles & Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="flex flex-col min-h-full font-sans text-slate-800 antialiased bg-slate-100">
    <!-- Operator Navigation Header -->
    <header class="no-print bg-slate-900 border-b border-slate-800 text-white sticky top-0 z-50 shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center space-x-8">
                    <a href="{{ route('operator.dashboard') }}" class="flex items-center space-x-2.5 font-bold text-white text-base">
                        <img src="{{ asset('images/logo.png') }}" alt="PUP Lopez Van Transport Logo" class="w-8 h-8 shrink-0 rounded-lg bg-white object-contain p-0.5 ring-1 ring-amber-500/40">
                        <span>Terminal Operator</span>
                    </a>

                    @if (Auth::user()->terminal_id)
                        <nav class="hidden md:flex items-center space-x-4">
                            <a href="{{ route('operator.dashboard') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('operator.dashboard') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }} transition">
                                Dashboard
                            </a>
                            <a href="{{ route('operator.trips.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('operator.trips.*') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }} transition">
                                Trips &amp; Schedules
                            </a>
                            <a href="{{ route('operator.reservations.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('operator.reservations.*') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }} transition">
                                Boarding Lists
                            </a>
                            <a href="{{ route('operator.terminal.edit') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('operator.terminal.*') ? 'bg-slate-800 text-amber-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }} transition">
                                My Terminal
                            </a>
                        </nav>
                    @endif
                </div>

                <div class="flex items-center space-x-3">
                    <div class="hidden md:flex items-center space-x-2 pl-3 border-l border-slate-700">
                        <span class="text-xs text-slate-300">{{ Auth::user()->name }}</span>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="text-xs bg-slate-800 hover:bg-slate-700 text-white px-3 py-1.5 rounded-lg border border-slate-700 transition cursor-pointer">
                                Logout
                            </button>
                        </form>
                    </div>

                    <!-- Mobile logout -->
                    <form action="{{ route('logout') }}" method="POST" class="md:hidden">
                        @csrf
                        <button type="submit" class="text-xs bg-slate-800 hover:bg-slate-700 text-white px-3 py-1.5 rounded-lg border border-slate-700 transition cursor-pointer">
                            Logout
                        </button>
                    </form>
                </div>
            </div>
        </div>

        @if (Auth::user()->terminal_id)
            <!-- Mobile navigation bar -->
            <nav aria-label="Mobile navigation" class="md:hidden border-t border-slate-800 bg-slate-900">
                <div class="max-w-7xl mx-auto px-2 py-1.5 flex items-center justify-around gap-1 overflow-x-auto">
                    <a href="{{ route('operator.dashboard') }}" class="px-2 sm:px-3 py-1.5 rounded-lg text-[11px] sm:text-xs whitespace-nowrap transition {{ request()->routeIs('operator.dashboard') ? 'bg-slate-800 text-amber-400 font-semibold' : 'font-medium text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('operator.trips.index') }}" class="px-2 sm:px-3 py-1.5 rounded-lg text-[11px] sm:text-xs whitespace-nowrap transition {{ request()->routeIs('operator.trips.*') ? 'bg-slate-800 text-amber-400 font-semibold' : 'font-medium text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                        Trips &amp; Schedules
                    </a>
                    <a href="{{ route('operator.reservations.index') }}" class="px-2 sm:px-3 py-1.5 rounded-lg text-[11px] sm:text-xs whitespace-nowrap transition {{ request()->routeIs('operator.reservations.*') ? 'bg-slate-800 text-amber-400 font-semibold' : 'font-medium text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                        Boarding Lists
                    </a>
                    <a href="{{ route('operator.terminal.edit') }}" class="px-2 sm:px-3 py-1.5 rounded-lg text-[11px] sm:text-xs whitespace-nowrap transition {{ request()->routeIs('operator.terminal.*') ? 'bg-slate-800 text-amber-400 font-semibold' : 'font-medium text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                        My Terminal
                    </a>
                </div>
            </nav>
        @endif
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
