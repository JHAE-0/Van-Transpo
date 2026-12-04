@extends('layouts.system')

@section('title', 'System Activity Logs')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-2xs font-bold bg-emerald-100 text-emerald-800 mb-1">
                Audit Trail
            </span>
            <h1 class="text-2xl font-bold text-slate-900">System &amp; Operator Activity Logs</h1>
            <p class="text-xs text-slate-500 mt-1">
                Complete activity record for system owner and terminal operator sessions.
            </p>
        </div>

        <span class="self-start sm:self-auto text-xs font-semibold px-3 py-1 rounded-full bg-white border border-slate-200 text-slate-700">
            Showing {{ $logs->count() }} {{ $logs->count() === 1 ? 'entry' : 'entries' }}
        </span>
    </div>

    @include('partials.activity-log-table', [
        'logs' => $logs,
        'actionUrl' => route('system.logs'),
        'accent' => 'emerald',
        'showRoleFilter' => true,
        'selectedRole' => $selectedRole,
        'selectedType' => $selectedType,
        'search' => $search,
    ])
</div>
@endsection
