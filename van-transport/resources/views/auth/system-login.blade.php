@extends('layouts.portal-auth')

@section('title', 'System Owner Log In - PUP Lopez Van Transport')
@section('header_class', 'bg-slate-950 border-b border-slate-800')
@section('brand_badge_class', 'bg-emerald-500')
@section('brand_icon', '🛡️')
@section('brand_title', 'System Console')

@section('content')
<div class="max-w-md mx-auto my-8">
    <div class="bg-white rounded-2xl p-8 border border-slate-200 shadow-2xs">
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-slate-950 text-emerald-400 flex items-center justify-center text-xl mx-auto mb-3 shadow-xs">
                🛡️
            </div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-emerald-100 text-emerald-800 mb-2">
                System Console
            </span>
            <h1 class="text-2xl font-bold text-slate-900">System Owner Log In</h1>
            <p class="text-xs text-slate-500 mt-1">
                Sign in to create, deactivate, and remove terminal operator accounts.
            </p>
        </div>

        <form action="{{ route('system.login.post') }}" method="POST" class="space-y-4">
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
                    placeholder="owner@example.com"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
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
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                >
            </div>

            <div class="flex items-center justify-between text-xs pt-1">
                <label class="flex items-center space-x-2 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-400">
                    <span class="text-slate-600">Remember this device</span>
                </label>
            </div>

            <div class="pt-2">
                <button
                    type="submit"
                    class="w-full inline-flex justify-center items-center px-5 py-2.5 rounded-xl bg-emerald-600 text-white font-bold text-sm hover:bg-emerald-700 active:bg-emerald-800 transition shadow-xs cursor-pointer"
                >
                    System Owner Log In
                </button>
            </div>
        </form>

        <p class="text-2xs text-slate-400 text-center mt-6">
            Terminal operator?
            <a href="{{ route('operator.login') }}" class="font-semibold text-slate-500 hover:text-slate-700 hover:underline">Operator log in</a>
        </p>
    </div>
</div>
@endsection
