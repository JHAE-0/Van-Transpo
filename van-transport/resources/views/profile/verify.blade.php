@extends('layouts.app')

@section('title', 'Verify Profile Changes - PUP Lopez Van Transport')

@section('content')
<div class="max-w-md mx-auto my-8">
    <div class="bg-white rounded-2xl p-8 border border-slate-200 shadow-xs">
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-amber-500 text-white flex items-center justify-center text-xl mx-auto mb-3 shadow-xs">
                📱
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Verify Profile Changes</h1>
            <p class="text-xs text-slate-500 mt-1">
                Enter the 6-digit code we sent to <span class="font-semibold text-slate-700">{{ $phone }}</span> to confirm your updates.
            </p>
        </div>

        @if (session('status'))
            <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-emerald-800 text-xs font-medium">
                {{ session('status') }}
            </div>
        @endif

        @if ($demoCode)
            <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 p-3 text-amber-800 text-xs">
                Demo mode: your verification code is
                <span class="font-mono font-bold text-sm tracking-widest">{{ $demoCode }}</span>
            </div>
        @endif

        <div class="mb-5 rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-xs space-y-1.5">
            <div class="flex justify-between">
                <span class="text-slate-500">Full Name:</span>
                <span class="font-semibold text-slate-900">{{ $pendingName }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-slate-500">Mobile Number:</span>
                <span class="font-mono font-semibold text-slate-900">{{ $pendingPhone }}</span>
            </div>
            @if ($hasPasswordChange)
                <div class="flex justify-between">
                    <span class="text-slate-500">Password:</span>
                    <span class="font-semibold text-emerald-700">Will be updated</span>
                </div>
            @endif
        </div>

        <form action="{{ route('profile.verify.post') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="code" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    6-Digit Code <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="code"
                    name="code"
                    value="{{ old('code') }}"
                    required
                    autofocus
                    inputmode="numeric"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    autocomplete="one-time-code"
                    placeholder="123456"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-center text-lg tracking-[0.35em] font-mono text-slate-800 placeholder-slate-300 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
            </div>

            <div class="pt-2">
                <button
                    type="submit"
                    class="w-full inline-flex justify-center items-center px-5 py-2.5 rounded-xl bg-amber-500 text-white font-bold text-sm hover:bg-amber-600 active:bg-amber-700 transition shadow-xs cursor-pointer"
                >
                    Verify &amp; Save Changes
                </button>
            </div>
        </form>

        <div class="mt-6 pt-4 border-t border-slate-200 space-y-3">
            <form action="{{ route('profile.resend') }}" method="POST">
                @csrf
                <button
                    type="submit"
                    class="w-full inline-flex justify-center items-center px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 font-semibold text-xs hover:bg-slate-50 transition cursor-pointer"
                >
                    Resend Verification Code
                </button>
            </form>

            <p class="text-2xs text-slate-400 text-center">
                Need to adjust something?
                <a href="{{ route('profile.edit') }}" class="font-semibold text-amber-600 hover:underline">Back to Edit Profile</a>
            </p>
        </div>
    </div>
</div>
@endsection
