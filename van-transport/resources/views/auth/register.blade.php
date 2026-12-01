@extends('layouts.app')

@section('title', 'Create Account - PUP Lopez Van Transport')

@section('content')
<div class="max-w-md mx-auto my-8">
    <div class="bg-white rounded-2xl p-8 border border-slate-200 shadow-xs">
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-amber-500 text-white flex items-center justify-center text-xl mx-auto mb-3 shadow-xs">
                🚐
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Create Your Commuter Account</h1>
            <p class="text-xs text-slate-500 mt-1">
                Register once to reserve seats and track your bookings. We will text you a 6-digit code to verify your mobile number.
            </p>
        </div>

        <form action="{{ route('register.post') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Full Name <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    autofocus
                    maxlength="100"
                    placeholder="e.g. Juan Dela Cruz"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
            </div>

            <div>
                <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Philippine Mobile Number <span class="text-rose-500">*</span>
                </label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    value="{{ old('phone') }}"
                    required
                    placeholder="09XXXXXXXXX or +639XXXXXXXXX"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden font-mono"
                >
                <p class="text-2xs text-slate-400 mt-1">Used to identify your reservations, for the boarding manifest, and to send your verification code.</p>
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
                    autocomplete="new-password"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
                <p class="text-2xs text-slate-400 mt-1">At least 8 characters.</p>
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Confirm Password <span class="text-rose-500">*</span>
                </label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
            </div>

            <div class="pt-2">
                <button
                    type="submit"
                    class="w-full inline-flex justify-center items-center px-5 py-2.5 rounded-xl bg-amber-500 text-white font-bold text-sm hover:bg-amber-600 active:bg-amber-700 transition shadow-xs cursor-pointer"
                >
                    Send Verification Code
                </button>
            </div>
        </form>

        <p class="text-xs text-slate-500 text-center mt-6">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-amber-600 hover:underline">Log in</a>
        </p>
        <p class="text-2xs text-slate-400 text-center mt-3">
            Admin accounts are created by the van operator.
        </p>
    </div>
</div>
@endsection
