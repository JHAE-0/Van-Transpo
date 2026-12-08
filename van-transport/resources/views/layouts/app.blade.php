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
<body class="flex flex-col min-h-full font-sans text-slate-800 antialiased bg-slate-50 overflow-x-hidden">
    @php($hideSiteNav = trim($__env->yieldContent('hide_nav')) !== '')

    <!-- Navigation -->
    <header class="no-print bg-white border-b border-slate-200 sticky top-0 z-50 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center min-w-0">
                    @if ($hideSiteNav)
                        <div class="flex items-center space-x-2.5 sm:space-x-3 text-slate-900 min-w-0">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 shrink-0 rounded-xl bg-amber-500 flex items-center justify-center text-white font-bold text-base sm:text-lg shadow-sm">
                                🚐
                            </div>
                            <div class="min-w-0">
                                <span class="font-bold text-sm sm:text-lg leading-tight block text-slate-900 truncate">PUP Lopez Van Transport</span>
                                <span class="text-[11px] sm:text-xs text-slate-500 font-medium block truncate">Commuter Map &amp; Reservation System</span>
                            </div>
                        </div>
                    @else
                        <a href="{{ route('home') }}" class="flex items-center space-x-2.5 sm:space-x-3 text-slate-900 group min-w-0">
                            <div class="w-9 h-9 sm:w-10 sm:h-10 shrink-0 rounded-xl bg-amber-500 flex items-center justify-center text-white font-bold text-base sm:text-lg shadow-sm group-hover:bg-amber-600 transition">
                                🚐
                            </div>
                            <div class="min-w-0">
                                <span class="font-bold text-sm sm:text-lg leading-tight block text-slate-900 truncate">PUP Lopez Van Transport</span>
                                <span class="text-[11px] sm:text-xs text-slate-500 font-medium block truncate">Commuter Map &amp; Reservation System</span>
                            </div>
                        </a>
                    @endif
                </div>

                @unless ($hideSiteNav)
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
                        @if (auth()->user()->isStudent())
                            <a href="{{ route('reservations.my') }}" class="text-sm font-medium {{ request()->routeIs('reservations.*') ? 'text-amber-600 font-semibold' : 'text-slate-600 hover:text-slate-900' }} transition">
                                My Reservations
                            </a>
                        @endif

                        @if (auth()->user()->isOperator())
                            <a href="{{ route('operator.dashboard') }}" class="text-sm font-medium {{ request()->routeIs('operator.*') ? 'text-amber-600 font-semibold' : 'text-slate-600 hover:text-slate-900' }} transition">
                                Operator Dashboard
                            </a>
                        @elseif (auth()->user()->isSuperAdmin())
                            <a href="{{ route('system.operators.index') }}" class="text-sm font-medium {{ request()->routeIs('system.*') ? 'text-amber-600 font-semibold' : 'text-slate-600 hover:text-slate-900' }} transition">
                                System Console
                            </a>
                        @endif

                        <div class="pl-4 border-l border-slate-200">
                            @include('layouts.partials.user-menu')
                        </div>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center px-3.5 py-1.5 rounded-lg bg-amber-500 text-white text-xs font-semibold hover:bg-amber-600 transition shadow-xs">
                            Log In
                        </a>
                    @endauth
                </nav>

                <!-- Mobile auth action -->
                <div class="flex items-center gap-2 md:hidden shrink-0">
                    @auth
                        @include('layouts.partials.user-menu')
                    @else
                        <a href="{{ route('login') }}" class="inline-flex items-center px-3 py-1.5 rounded-lg bg-amber-500 text-white text-xs font-semibold hover:bg-amber-600 transition shadow-xs">
                            Log In
                        </a>
                    @endauth
                </div>
                @endunless
            </div>
        </div>

        <!-- Mobile navigation bar -->
        @unless ($hideSiteNav)
        <nav aria-label="Mobile navigation" class="md:hidden border-t border-slate-100 bg-slate-50/80">
            <div class="max-w-7xl mx-auto px-2 py-1.5 flex items-center justify-around gap-1 overflow-x-auto">
                <a href="{{ route('home') }}" class="px-2 sm:px-3 py-1.5 rounded-lg text-[11px] sm:text-xs whitespace-nowrap transition {{ request()->routeIs('home') ? 'bg-amber-100/80 text-amber-700 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                    Home
                </a>
                <a href="{{ route('map') }}" class="px-2 sm:px-3 py-1.5 rounded-lg text-[11px] sm:text-xs whitespace-nowrap transition {{ request()->routeIs('map') || request()->routeIs('stops.*') ? 'bg-amber-100/80 text-amber-700 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                    Map &amp; Stops
                </a>
                <a href="{{ route('search') }}" class="px-2 sm:px-3 py-1.5 rounded-lg text-[11px] sm:text-xs whitespace-nowrap transition {{ request()->routeIs('search') ? 'bg-amber-100/80 text-amber-700 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                    Search Trips
                </a>

                @auth
                    @if (auth()->user()->isStudent())
                        <a href="{{ route('reservations.my') }}" class="px-2 sm:px-3 py-1.5 rounded-lg text-[11px] sm:text-xs whitespace-nowrap transition {{ request()->routeIs('reservations.*') ? 'bg-amber-100/80 text-amber-700 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                            My Reservations
                        </a>
                    @endif

                    @if (auth()->user()->isOperator())
                        <a href="{{ route('operator.dashboard') }}" class="px-2 sm:px-3 py-1.5 rounded-lg text-[11px] sm:text-xs whitespace-nowrap transition {{ request()->routeIs('operator.*') ? 'bg-amber-100/80 text-amber-700 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                            Operator Dashboard
                        </a>
                    @elseif (auth()->user()->isSuperAdmin())
                        <a href="{{ route('system.operators.index') }}" class="px-2 sm:px-3 py-1.5 rounded-lg text-[11px] sm:text-xs whitespace-nowrap transition {{ request()->routeIs('system.*') ? 'bg-amber-100/80 text-amber-700 font-semibold' : 'font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                            System Console
                        </a>
                    @endif
                @endauth
            </div>
        </nav>
        @endunless
    </header>

    <!-- Flash Notifications -->
    <main class="relative z-10 flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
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
    <footer class="no-print relative z-10 bg-white border-t border-slate-200 mt-auto">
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

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const menus = document.querySelectorAll('[data-user-menu]');
        if (!menus.length) return;

        function closeAll(exceptMenu = null) {
            menus.forEach(menu => {
                if (menu === exceptMenu) return;
                const toggle = menu.querySelector('[data-user-menu-toggle]');
                const panel = menu.querySelector('[data-user-menu-panel]');
                const chevron = menu.querySelector('[data-user-menu-chevron]');
                panel?.classList.add('hidden');
                toggle?.setAttribute('aria-expanded', 'false');
                chevron?.classList.remove('rotate-180');
            });
        }

        menus.forEach(menu => {
            const toggle = menu.querySelector('[data-user-menu-toggle]');
            const panel = menu.querySelector('[data-user-menu-panel]');
            const chevron = menu.querySelector('[data-user-menu-chevron]');

            toggle?.addEventListener('click', function (e) {
                e.stopPropagation();
                const isOpen = !panel.classList.contains('hidden');
                closeAll(menu);
                panel.classList.toggle('hidden', isOpen);
                toggle.setAttribute('aria-expanded', String(!isOpen));
                chevron?.classList.toggle('rotate-180', !isOpen);
            });
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('[data-user-menu]')) {
                closeAll();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeAll();
            }
        });
    });
    </script>

    @stack('scripts')
</body>
</html>
