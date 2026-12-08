@extends('layouts.system')

@section('title', 'Terminal Operators')

@section('content')
<div class="space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Terminal Operators</h1>
            <p class="text-xs text-slate-500 mt-1">
                Review operator registration requests, assign terminals, and manage operator accounts.
            </p>
        </div>

        <div class="flex items-center gap-2 self-start sm:self-auto">
            @if ($pendingRequests->isNotEmpty())
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                    {{ $pendingRequests->count() }} Pending {{ $pendingRequests->count() === 1 ? 'Approval' : 'Approvals' }}
                </span>
            @endif
        </div>
    </div>

    <!-- Pending Operator Registration Requests -->
    <section class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700">
                Pending Operator Approvals
            </h2>
        </div>

        @if ($pendingRequests->isEmpty())
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs text-xs text-slate-500">
                No pending operator registration requests right now. New operators can register and verify their mobile number on the operator portal.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($pendingRequests as $pendingOperator)
                    <div class="bg-amber-50/50 rounded-2xl p-5 border border-amber-200 shadow-2xs space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">{{ $pendingOperator->name }}</h3>
                                <p class="text-xs text-slate-600">{{ $pendingOperator->email }}</p>
                            </div>
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-2xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                Pending Approval
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                            <div class="rounded-xl bg-white border border-amber-100 px-3 py-2">
                                <span class="block text-2xs uppercase font-semibold tracking-wider text-slate-400">Verified Mobile</span>
                                <span class="font-mono text-sm font-semibold text-slate-800">{{ $pendingOperator->phone }}</span>
                            </div>
                            <div class="rounded-xl bg-white border border-amber-100 px-3 py-2">
                                <span class="block text-2xs uppercase font-semibold tracking-wider text-slate-400">Requested</span>
                                <span class="text-sm font-semibold text-slate-800">{{ $pendingOperator->created_at?->format('M j, Y h:i A') ?? '—' }}</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 pt-1">
                            <form action="{{ route('system.operators.approve', $pendingOperator) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition shadow-xs cursor-pointer">
                                    Approve Operator
                                </button>
                            </form>

                            <form action="{{ route('system.operators.reject', $pendingOperator) }}" method="POST" onsubmit="return confirm('Decline operator request for {{ addslashes($pendingOperator->name) }}?');">
                                @csrf
                                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold hover:bg-rose-100 transition cursor-pointer">
                                    Decline
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Approved & Active/Inactive Terminal Operators -->
    <section class="space-y-3">
        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-700">
            Operator Accounts ({{ $operators->count() }})
        </h2>

        @if ($operators->isEmpty())
            <div class="bg-white rounded-2xl p-8 border border-slate-200 shadow-2xs text-center">
                <div class="text-3xl mb-2">🚐</div>
                <h3 class="text-sm font-bold text-slate-800">No approved terminal operators yet</h3>
                <p class="text-xs text-slate-500 mt-1">
                    Approve a pending operator registration request above to get started.
                </p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($operators as $operator)
                    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-2xs space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">{{ $operator->name }}</h3>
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
                                <span class="block text-2xs uppercase font-semibold tracking-wider text-slate-400">Assigned Terminal</span>
                                <span class="text-sm font-semibold text-slate-800">{{ $operator->terminal?->name ?? 'Unassigned (Pending Setup)' }}</span>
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

                        <!-- Assign / Change Terminal -->
                        <form action="{{ route('system.operators.update_terminal', $operator) }}" method="POST" class="flex flex-col sm:flex-row gap-2">
                            @csrf
                            @method('PATCH')
                            <select
                                name="terminal_id"
                                aria-label="Assigned terminal for {{ $operator->name }}"
                                class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-800 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 transition outline-hidden"
                            >
                                <option value="">-- Unassigned --</option>
                                @foreach ($terminals as $terminal)
                                    <option value="{{ $terminal->id }}" @selected((int) $operator->terminal_id === (int) $terminal->id)>
                                        {{ $terminal->name }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold hover:bg-slate-900 transition cursor-pointer shrink-0">
                                Set Terminal
                            </button>
                        </form>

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
    </section>

    @if ($rejectedRequests->isNotEmpty())
        <section class="space-y-3">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">
                Declined Requests ({{ $rejectedRequests->count() }})
            </h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($rejectedRequests as $rejectedOperator)
                    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-2xs flex items-center justify-between gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">{{ $rejectedOperator->name }}</h3>
                            <p class="text-xs text-slate-500">{{ $rejectedOperator->email }} &bull; {{ $rejectedOperator->phone }}</p>
                        </div>
                        <form action="{{ route('system.operators.destroy', $rejectedOperator) }}" method="POST" onsubmit="return confirm('Remove declined request for {{ addslashes($rejectedOperator->name) }}?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer">
                                Delete
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
