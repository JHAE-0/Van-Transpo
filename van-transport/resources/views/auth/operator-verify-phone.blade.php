@extends('layouts.portal-auth')

@section('title', 'Verify Operator Mobile Number - PUP Lopez Van Transport')
@section('header_class', 'bg-slate-900 border-b border-slate-800')
@section('brand_badge_class', 'bg-amber-500')
@section('brand_icon', '🚐')
@section('brand_title', 'Terminal Operator')

@section('content')
<div class="max-w-md mx-auto my-6 sm:my-8">
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-xs">
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-slate-900 text-amber-400 flex items-center justify-center text-xl mx-auto mb-3 shadow-xs">
                📱
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Verify Your Mobile Number</h1>
            <p class="text-xs text-slate-500 mt-1">
                Enter the 6-digit code we sent to <span class="font-semibold text-slate-700">{{ $phone }}</span> to submit your operator request for approval.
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

        <form action="{{ route('operator.register.verify.post') }}" method="POST" class="space-y-4">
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
                    class="w-full inline-flex justify-center items-center px-5 py-2.5 rounded-xl bg-slate-900 text-white font-bold text-sm hover:bg-slate-800 active:bg-slate-950 transition shadow-xs cursor-pointer"
                >
                    Verify &amp; Submit for Approval
                </button>
            </div>
        </form>

        <div class="mt-6 pt-4 border-t border-slate-200 space-y-3">
            <form action="{{ route('operator.register.resend') }}" method="POST">
                @csrf
                <button
                    type="submit"
                    class="w-full inline-flex justify-center items-center px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 font-semibold text-xs hover:bg-slate-50 transition cursor-pointer"
                >
                    Resend Verification Code
                </button>
            </form>

            <p class="text-2xs text-slate-400 text-center">
                Wrong number?
                <a href="{{ route('operator.register') }}" class="font-semibold text-amber-600 hover:underline">Use a different number</a>
            </p>
        </div>
    </div>
</div>
@endsection
