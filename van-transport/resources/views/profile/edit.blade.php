@extends('layouts.app')

@section('title', 'Edit Profile - PUP Lopez Van Transport')

@section('content')
<div class="max-w-xl mx-auto space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold uppercase tracking-wider bg-amber-100 text-amber-800 mb-1">
                Student Account
            </span>
            <h1 class="text-2xl font-bold text-slate-900">Edit Profile</h1>
            <p class="text-xs text-slate-500 mt-1">
                Update your name, mobile number, or password. Saving changes requires entering a 6-digit SMS verification code.
            </p>
        </div>

        <a href="{{ route('reservations.my') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">
            &larr; My Reservations
        </a>
    </div>

    @if ($hasPendingVerification)
        <div class="rounded-xl border border-amber-300 bg-amber-50/90 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="text-xs text-amber-950">
                <strong class="font-bold block">Pending verification</strong>
                You have unverified profile changes waiting for your 6-digit code.
            </div>
            <a href="{{ route('profile.verify') }}" class="shrink-0 inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 transition">
                Enter Verification Code &rarr;
            </a>
        </div>
    @endif

    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-xs">
        <form action="{{ route('profile.update.request') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Full Name <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    value="{{ old('name', $user->name) }}"
                    required
                    autocomplete="name"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
            </div>

            <div>
                <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    Mobile Number <span class="text-rose-500">*</span>
                </label>
                <input
                    type="text"
                    id="phone"
                    name="phone"
                    value="{{ old('phone', $user->phone) }}"
                    required
                    autocomplete="tel"
                    inputmode="tel"
                    placeholder="09123456789"
                    class="w-full font-mono rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                >
                <p class="text-2xs text-slate-500 mt-1">Philippine mobile format (`09XXXXXXXXX` or `+639XXXXXXXXX`). Changing your number sends the code to the new number.</p>
            </div>

            <div class="pt-3 border-t border-slate-100 space-y-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Change Password</h2>
                    <p class="text-2xs text-slate-500">Leave blank if you do not want to change your password.</p>
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        New Password
                    </label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="At least 8 characters"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                    >
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        Confirm New Password
                    </label>
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        minlength="8"
                        autocomplete="new-password"
                        placeholder="Repeat new password"
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 transition outline-hidden"
                    >
                </div>
            </div>

            <div class="pt-3">
                <button
                    type="submit"
                    class="w-full inline-flex justify-center items-center px-5 py-2.5 rounded-xl bg-amber-500 text-white font-bold text-sm hover:bg-amber-600 active:bg-amber-700 transition shadow-xs cursor-pointer"
                >
                    Save Changes &amp; Send Verification Code
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
