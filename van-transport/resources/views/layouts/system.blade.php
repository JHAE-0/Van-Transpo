<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'System Console') - PUP Lopez Van Transport</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="flex flex-col min-h-full font-sans text-slate-800 antialiased bg-slate-100">
    <header class="bg-slate-950 text-white border-b border-slate-800 sticky top-0 z-50 shadow-md">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center space-x-8">
                    <a href="{{ route('system.operators.index') }}" class="flex items-center space-x-2.5 font-bold text-white text-base">
                        <span class="w-8 h-8 rounded-lg bg-emerald-500 flex items-center justify-center text-white text-sm">
                            🛡️
                        </span>
                        <span>System Console</span>
                    </a>
                    <nav class="hidden sm:flex items-center space-x-2">
                        <a href="{{ route('system.operators.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('system.operators.*') ? 'bg-slate-800 text-emerald-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }} transition">
                            Terminal Operators
                        </a>
                        <a href="{{ route('system.users.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold {{ request()->routeIs('system.users.*') ? 'bg-slate-800 text-emerald-400' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }} transition">
                            Users
                        </a>
                    </nav>
                </div>

                <div class="flex items-center space-x-3">
                    <div class="flex items-center space-x-2">
                        <span class="text-xs text-slate-300">{{ Auth::user()->name }}</span>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="text-xs bg-slate-800 hover:bg-slate-700 text-slate-200 px-3 py-1.5 rounded-lg border border-slate-700 transition cursor-pointer">
                                Logout
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <!-- Mobile navigation bar -->
        <nav aria-label="Mobile navigation" class="sm:hidden border-t border-slate-800 bg-slate-950">
            <div class="max-w-6xl mx-auto px-2 py-1.5 flex items-center justify-around gap-1 overflow-x-auto">
                <a href="{{ route('system.operators.index') }}" class="px-2.5 py-1.5 rounded-lg text-[11px] whitespace-nowrap transition {{ request()->routeIs('system.operators.*') ? 'bg-slate-800 text-emerald-400 font-semibold' : 'font-medium text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                    Terminal Operators
                </a>
                <a href="{{ route('system.users.index') }}" class="px-2.5 py-1.5 rounded-lg text-[11px] whitespace-nowrap transition {{ request()->routeIs('system.users.*') ? 'bg-slate-800 text-emerald-400 font-semibold' : 'font-medium text-slate-300 hover:text-white hover:bg-slate-800/60' }}">
                    Users
                </a>
            </div>
        </nav>
    </header>

    <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @if (session('success'))
            <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-200 p-4 text-emerald-800 flex items-start space-x-3 shadow-xs">
                <svg class="h-5 w-5 text-emerald-500 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-sm font-medium">{{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 p-4 text-rose-800 flex items-start space-x-3 shadow-xs">
                <svg class="h-5 w-5 text-rose-500 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-sm font-medium">{{ session('error') }}</div>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 p-4 text-rose-800 shadow-xs">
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
