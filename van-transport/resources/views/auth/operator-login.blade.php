@extends('layouts.portal-auth')

@section('title', 'Terminal Operator Log In - PUP Lopez Van Transport')
@section('header_class', 'bg-slate-900 border-b border-slate-800')
@section('brand_badge_class', 'bg-white p-0.5 overflow-hidden')
@section('brand_icon')
    <img src="{{ asset('images/logo.png') }}" alt="PUP Lopez Van Transport Logo" class="w-full h-full object-contain">
@endsection
@section('brand_title', 'Terminal Operator')

@section('content')
@php
    $speedingVans = [
        ['top' => '7%',  'duration' => '5.2s', 'delay' => '-1.1s', 'width' => 'w-12', 'opacity' => 'opacity-30', 'body' => '#f59e0b', 'stripe' => '#b45309'],
        ['top' => '13%', 'duration' => '3.8s', 'delay' => '-2.9s', 'width' => 'w-10', 'opacity' => 'opacity-25', 'body' => '#475569', 'stripe' => '#1e293b'],
        ['top' => '19%', 'duration' => '6.4s', 'delay' => '-4.2s', 'width' => 'w-14', 'opacity' => 'opacity-35', 'body' => '#f59e0b', 'stripe' => '#d97706'],
        ['top' => '26%', 'duration' => '4.1s', 'delay' => '-0.7s', 'width' => 'w-11', 'opacity' => 'opacity-25', 'body' => '#10b981', 'stripe' => '#047857'],
        ['top' => '33%', 'duration' => '7.0s', 'delay' => '-5.1s', 'width' => 'w-9',  'opacity' => 'opacity-20', 'body' => '#64748b', 'stripe' => '#334155'],
        ['top' => '40%', 'duration' => '4.6s', 'delay' => '-2.2s', 'width' => 'w-14', 'opacity' => 'opacity-35', 'body' => '#f59e0b', 'stripe' => '#b45309'],
        ['top' => '47%', 'duration' => '3.6s', 'delay' => '-1.6s', 'width' => 'w-10', 'opacity' => 'opacity-25', 'body' => '#0ea5e9', 'stripe' => '#0369a1'],
        ['top' => '54%', 'duration' => '5.8s', 'delay' => '-3.4s', 'width' => 'w-12', 'opacity' => 'opacity-30', 'body' => '#334155', 'stripe' => '#0f172a'],
        ['top' => '61%', 'duration' => '4.3s', 'delay' => '-0.4s', 'width' => 'w-16', 'opacity' => 'opacity-40', 'body' => '#f59e0b', 'stripe' => '#b45309'],
        ['top' => '68%', 'duration' => '6.1s', 'delay' => '-4.8s', 'width' => 'w-10', 'opacity' => 'opacity-25', 'body' => '#10b981', 'stripe' => '#047857'],
        ['top' => '75%', 'duration' => '3.9s', 'delay' => '-2.5s', 'width' => 'w-12', 'opacity' => 'opacity-30', 'body' => '#64748b', 'stripe' => '#334155'],
        ['top' => '82%', 'duration' => '5.0s', 'delay' => '-1.3s', 'width' => 'w-14', 'opacity' => 'opacity-35', 'body' => '#f59e0b', 'stripe' => '#d97706'],
        ['top' => '89%', 'duration' => '4.4s', 'delay' => '-3.7s', 'width' => 'w-11', 'opacity' => 'opacity-25', 'body' => '#0ea5e9', 'stripe' => '#0369a1'],
        ['top' => '94%', 'duration' => '6.8s', 'delay' => '-2.0s', 'width' => 'w-10', 'opacity' => 'opacity-20', 'body' => '#475569', 'stripe' => '#1e293b'],
    ];
@endphp

<div class="fixed inset-0 z-0 pointer-events-none overflow-hidden bg-gradient-to-b from-slate-100 via-slate-100 to-amber-50/40" aria-hidden="true">
    @foreach ($speedingVans as $van)
        <div
            class="login-speed-van {{ $van['width'] }} {{ $van['opacity'] }}"
            style="top: {{ $van['top'] }}; --van-duration: {{ $van['duration'] }}; --van-delay: {{ $van['delay'] }};"
        >
            <svg viewBox="0 0 96 42" fill="none" xmlns="http://www.w3.org/2000/svg" class="w-full h-auto drop-shadow-xs">
                <!-- Speed lines -->
                <line x1="1" y1="14" x2="18" y2="14" stroke="{{ $van['body'] }}" stroke-width="2" stroke-linecap="round" opacity="0.55" />
                <line x1="5" y1="21" x2="20" y2="21" stroke="{{ $van['body'] }}" stroke-width="2" stroke-linecap="round" opacity="0.75" />
                <line x1="0" y1="28" x2="16" y2="28" stroke="{{ $van['body'] }}" stroke-width="1.75" stroke-linecap="round" opacity="0.45" />
                <!-- Van body -->
                <path d="M24 12C24 9.79086 25.7909 8 28 8H66C70.5 8 74.5 10.2 77.5 14L83 18.5C84.9 20 86 22.3 86 24.7V29C86 30.6569 84.6569 32 83 32H27C25.3431 32 24 30.6569 24 29V12Z" fill="{{ $van['body'] }}" />
                <!-- Accent stripe -->
                <rect x="24" y="23" width="62" height="3" fill="{{ $van['stripe'] }}" opacity="0.7" />
                <!-- Windows -->
                <rect x="29" y="12" width="11" height="8" rx="1.5" fill="#e2e8f0" />
                <rect x="43" y="12" width="11" height="8" rx="1.5" fill="#e2e8f0" />
                <rect x="57" y="12" width="10" height="8" rx="1.5" fill="#e2e8f0" />
                <path d="M70 12H74.5L79.5 18.5H70V12Z" fill="#bae6fd" />
                <!-- Headlight -->
                <rect x="83" y="24" width="3" height="3" rx="1" fill="#fef08a" />
                <!-- Wheels -->
                <circle cx="38" cy="32" r="5.5" fill="#1e293b" />
                <circle cx="38" cy="32" r="2.2" fill="#cbd5e1" />
                <circle cx="72" cy="32" r="5.5" fill="#1e293b" />
                <circle cx="72" cy="32" r="2.2" fill="#cbd5e1" />
            </svg>
        </div>
    @endforeach
</div>

<div class="relative z-10 max-w-md mx-auto my-8">
    <div class="bg-white/95 backdrop-blur-xs rounded-2xl p-8 border border-slate-200 shadow-2xs">
        <div class="text-center mb-6">
            <img src="{{ asset('images/logo.png') }}" alt="PUP Lopez Van Transport Logo" class="w-14 h-14 rounded-xl bg-white object-contain p-0.5 mx-auto mb-3 shadow-xs border border-slate-200">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-amber-100 text-amber-800 mb-2">
                Operator Portal
            </span>
            <h1 class="text-2xl font-bold text-slate-900">Terminal Operator Log In</h1>
            <p class="text-xs text-slate-500 mt-1">
                Sign in with your operator email address to manage your terminal, trips, and boarding lists.
            </p>
        </div>

        <form action="{{ route('operator.login.post') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Email Address <span class="text-rose-500">*</span>
                </label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="operator@example.com"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Password <span class="text-rose-500">*</span>
                </label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
            </div>

            <div class="flex items-center justify-between text-xs pt-1">
                <label class="flex items-center space-x-2 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-amber-500 focus:ring-amber-400">
                    <span class="text-slate-600">Remember this device</span>
                </label>
            </div>

            <div class="pt-2">
                <button
                    type="submit"
                    class="w-full inline-flex justify-center items-center px-5 py-2.5 rounded-xl bg-slate-900 text-white font-bold text-sm hover:bg-slate-800 active:bg-slate-950 transition shadow-xs cursor-pointer"
                >
                    Terminal Operator Log In
                </button>
            </div>
        </form>

        <p class="text-xs text-slate-500 text-center mt-6">
            New terminal operator?
            <a href="{{ route('operator.register') }}" class="font-semibold text-amber-600 hover:underline">Register for an account</a>
        </p>
        <p class="text-2xs text-slate-400 text-center mt-3">
            Commuter?
            <a href="{{ route('login') }}" class="font-semibold text-slate-500 hover:text-slate-700 hover:underline">Student log in</a>
        </p>
    </div>
</div>
@endsection
