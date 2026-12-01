@extends('layouts.app')

@section('title', 'Student Log In - PUP Lopez Van Transport')

@section('content')
<div class="max-w-md mx-auto my-8">
    <div class="bg-white rounded-2xl p-8 border border-slate-200 shadow-xs">
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-amber-500 text-white flex items-center justify-center text-xl mx-auto mb-3 shadow-xs">
                🚐
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Commuter Log In</h1>
            <p class="text-xs text-slate-500 mt-1">
                Log in with your registered mobile number to manage your van reservations.
            </p>
        </div>

        <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="identifier" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Mobile Number <span class="text-rose-500">*</span>
                </label>
                <input
                    type="tel"
                    id="identifier"
                    name="identifier"
                    value="{{ old('identifier') }}"
                    required
                    autofocus
                    autocomplete="username"
                    placeholder="09XXXXXXXXX"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden font-mono"
                >
                <p class="text-2xs text-slate-400 mt-1">Use the mobile number you registered with.</p>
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
                    class="w-full inline-flex justify-center items-center px-5 py-2.5 rounded-xl bg-amber-500 text-white font-bold text-sm hover:bg-amber-600 active:bg-amber-700 transition shadow-xs cursor-pointer"
                >
                    Log In
                </button>
            </div>
        </form>

        <p class="text-xs text-slate-500 text-center mt-6">
            Don't have an account?
            <a href="{{ route('register') }}" class="font-semibold text-amber-600 hover:underline">Create one</a>
        </p>
        <p class="text-2xs text-slate-400 text-center mt-3">
            Van operator?
            <a href="{{ route('admin.login') }}" class="font-semibold text-slate-500 hover:text-slate-700 hover:underline">Administrator log in</a>
        </p>
    </div>
</div>
@endsection
