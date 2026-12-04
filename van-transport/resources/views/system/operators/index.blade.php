@extends('layouts.system')

@section('title', 'Terminal Operators')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Terminal Operators</h1>
            <p class="text-xs text-slate-500 mt-1">
                Create, deactivate, reset, and remove operator accounts. Each operator is linked to one terminal.
            </p>
        </div>

        <a href="{{ route('system.operators.create') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-emerald-600 text-white font-semibold text-xs hover:bg-emerald-700 transition shadow-xs self-start sm:self-auto">
            + Create Operator
        </a>
    </div>

    @if ($operators->isEmpty())
        <div class="bg-white rounded-2xl p-8 border border-slate-200 shadow-2xs text-center">
            <div class="text-3xl mb-2">🚐</div>
            <h3 class="text-sm font-bold text-slate-800">No terminal operators yet</h3>
            <p class="text-xs text-slate-500 mt-1">
                Create the first operator account and assign it to a terminal.
            </p>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach ($operators as $operator)
                <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">{{ $operator->name }}</h2>
                            <p class="text-xs text-slate-500">{{ $operator->email }}</p>
                        </div>
                        @if ($operator->is_active)
                            <span class="inline-flex px-2 py-0.5 rounded-full text-2xs font-bold bg-emerald-100 text-emerald-800">Active</span>
                        @else
                            <span class="inline-flex px-2 py-0.5 rounded-full text-2xs font-bold bg-slate-200 text-slate-600">Inactive</span>
                        @endif
                    </div>

                    @php
                        $displayPhone = filled($operator->phone) ? $operator->phone : '09*********';
                        $isTemporaryPhone = $displayPhone === '09*********';
                    @endphp

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div class="rounded-xl bg-slate-50 border border-slate-100 px-3 py-2">
                            <span class="block text-2xs uppercase font-semibold tracking-wider text-slate-400">Terminal</span>
                            <span class="text-sm font-semibold text-slate-800">{{ $operator->terminal?->name ?? 'Unassigned' }}</span>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-100 px-3 py-2">
                            <span class="block text-2xs uppercase font-semibold tracking-wider text-slate-400">Mobile Number</span>
                            <div class="flex items-center gap-2">
                                <span class="font-mono text-sm font-semibold text-slate-800">{{ $displayPhone }}</span>
                                @if ($isTemporaryPhone)
                                    <span class="inline-flex px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-800">Temporary</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <form action="{{ route('system.operators.update_status', $operator) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="is_active" value="{{ $operator->is_active ? '0' : '1' }}">
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer">
                                {{ $operator->is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>

                        <form action="{{ route('system.operators.destroy', $operator) }}" method="POST" onsubmit="return confirm('Delete operator {{ addslashes($operator->name) }}? The terminal, its trips, and reservations will be kept.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                Delete
                            </button>
                        </form>
                    </div>

                    <div class="border-t border-slate-100 pt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <details>
                            <summary class="text-xs font-semibold text-slate-600 cursor-pointer hover:text-slate-900">Reset password</summary>
                            <form action="{{ route('system.operators.update_password', $operator) }}" method="POST" class="mt-3 space-y-2">
                                @csrf
                                @method('PATCH')
                                <input
                                    type="password"
                                    name="password"
                                    required
                                    minlength="8"
                                    placeholder="New password (min 8 characters)"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                                >
                                <input
                                    type="password"
                                    name="password_confirmation"
                                    required
                                    minlength="8"
                                    placeholder="Confirm new password"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                                >
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800 transition cursor-pointer">
                                    Update Password
                                </button>
                            </form>
                        </details>

                        <details>
                            <summary class="text-xs font-semibold text-slate-600 cursor-pointer hover:text-slate-900">Edit number</summary>
                            <form action="{{ route('system.operators.update_phone', $operator) }}" method="POST" class="mt-3 space-y-2">
                                @csrf
                                @method('PATCH')
                                <input
                                    type="text"
                                    name="phone"
                                    required
                                    value="{{ $isTemporaryPhone ? '' : $displayPhone }}"
                                    placeholder="09123456789"
                                    inputmode="tel"
                                    class="w-full font-mono rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                                >
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700 transition cursor-pointer">
                                    Update Number
                                </button>
                            </form>
                        </details>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
