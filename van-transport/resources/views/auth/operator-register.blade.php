@extends('layouts.portal-auth')

@section('title', 'Operator Registration - PUP Lopez Van Transport')
@section('header_class', 'bg-slate-900 border-b border-slate-800')
@section('brand_badge_class', 'bg-amber-500')
@section('brand_icon', '🚐')
@section('brand_title', 'Terminal Operator')

@section('content')
<div class="max-w-md mx-auto my-6 sm:my-8">
    <div class="bg-white/95 backdrop-blur-xs rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-2xs">
        <div class="text-center mb-6">
            <div class="w-12 h-12 rounded-xl bg-slate-900 text-amber-400 flex items-center justify-center text-xl mx-auto mb-3 shadow-xs">
                🚐
            </div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-amber-100 text-amber-800 mb-2">
                Operator Registration
            </span>
            <h1 class="text-2xl font-bold text-slate-900">Create Operator Account</h1>
            <p class="text-xs text-slate-500 mt-1">
                Verify your mobile number first, then your request will be reviewed by the System Owner.
            </p>
        </div>

        <form action="{{ route('operator.register.post') }}" method="POST" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                <div class="sm:col-span-7">
                    <label for="first_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        First Name <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="first_name"
                        name="first_name"
                        value="{{ old('first_name') }}"
                        required
                        autofocus
                        maxlength="80"
                        placeholder="e.g. Juan"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                    >
                </div>

                <div class="sm:col-span-5">
                    <label for="middle_initial" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Middle Initial
                    </label>
                    <input
                        type="text"
                        id="middle_initial"
                        name="middle_initial"
                        value="{{ old('middle_initial') }}"
                        maxlength="5"
                        placeholder="e.g. R"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                    >
                </div>

                <div class="sm:col-span-12">
                    <label for="last_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Last Name <span class="text-rose-500">*</span>
                    </label>
                    <input
                        type="text"
                        id="last_name"
                        name="last_name"
                        value="{{ old('last_name') }}"
                        required
                        maxlength="80"
                        placeholder="e.g. Dela Cruz"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                    >
                </div>
            </div>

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
                    autocomplete="email"
                    placeholder="operator@example.com"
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
                <p class="text-2xs text-slate-400 mt-1">We will send a 6-digit SMS code to verify this number.</p>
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
                    minlength="8"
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
                    minlength="8"
                    autocomplete="new-password"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
            </div>

            <div class="pt-2">
                <button
                    type="submit"
                    class="w-full inline-flex justify-center items-center px-5 py-2.5 rounded-xl bg-slate-900 text-white font-bold text-sm hover:bg-slate-800 active:bg-slate-950 transition shadow-xs cursor-pointer"
                >
                    Send Verification Code
                </button>
            </div>
        </form>

        <p class="text-xs text-slate-500 text-center mt-6">
            Already have an operator account?
            <a href="{{ route('operator.login') }}" class="font-semibold text-amber-600 hover:underline">Log in</a>
        </p>
    </div>
</div>
@endsection
