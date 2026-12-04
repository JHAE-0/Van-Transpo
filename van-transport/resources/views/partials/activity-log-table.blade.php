@php
    $accent = $accent ?? 'emerald';
    $showRoleFilter = $showRoleFilter ?? false;
    $selectedRole = $selectedRole ?? '';
    $selectedType = $selectedType ?? '';
    $search = $search ?? '';

    $focusClasses = $accent === 'amber'
        ? 'focus:border-amber-500 focus:ring-amber-200'
        : 'focus:border-emerald-500 focus:ring-emerald-200';
    $buttonClasses = $accent === 'amber'
        ? 'bg-amber-500 hover:bg-amber-600'
        : 'bg-emerald-600 hover:bg-emerald-700';
@endphp

<div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-2xs space-y-5">
    <form method="GET" action="{{ $actionUrl }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
        <div class="{{ $showRoleFilter ? 'sm:col-span-5' : 'sm:col-span-7' }}">
            <label for="log-search" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                Search Activity
            </label>
            <input
                type="text"
                id="log-search"
                name="q"
                value="{{ $search }}"
                placeholder="Actor, action, description, terminal..."
                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 {{ $focusClasses }} focus:ring-2 transition outline-hidden"
            >
        </div>

        @if ($showRoleFilter)
            <div class="sm:col-span-3">
                <label for="log-role" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Account Role
                </label>
                <select
                    id="log-role"
                    name="role"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 {{ $focusClasses }} focus:ring-2 transition outline-hidden"
                >
                    <option value="">All Roles</option>
                    <option value="super_admin" @selected($selectedRole === 'super_admin')>System Owner</option>
                    <option value="operator" @selected($selectedRole === 'operator')>Terminal Operators</option>
                </select>
            </div>
        @endif

        <div class="{{ $showRoleFilter ? 'sm:col-span-2' : 'sm:col-span-3' }}">
            <label for="log-type" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">
                Activity Type
            </label>
            <select
                id="log-type"
                name="type"
                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 {{ $focusClasses }} focus:ring-2 transition outline-hidden"
            >
                <option value="">All Activity</option>
                <option value="changes" @selected($selectedType === 'changes')>Changes &amp; Auth</option>
                <option value="views" @selected($selectedType === 'views')>Page Views</option>
            </select>
        </div>

        <div class="sm:col-span-2 flex items-end gap-2">
            <button
                type="submit"
                class="w-full px-4 py-2 rounded-xl {{ $buttonClasses }} text-white font-semibold text-sm transition shadow-2xs cursor-pointer"
            >
                Filter
            </button>
        </div>
    </form>

    @if ($logs->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center bg-slate-50/50">
            <div class="text-2xl mb-1">📋</div>
            <h3 class="text-sm font-bold text-slate-700">No Activity Logs Recorded Yet</h3>
            <p class="text-xs text-slate-500 mt-1">
                Actions performed while signed in will appear here automatically.
            </p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs sm:text-sm">
                <thead>
                    <tr class="text-xs uppercase font-semibold tracking-wider text-slate-400 bg-slate-50/70">
                        <th class="py-3 px-4">Timestamp</th>
                        <th class="py-3 px-4">Actor</th>
                        <th class="py-3 px-4">Activity</th>
                        <th class="py-3 px-4">Request</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($logs as $entry)
                        @php
                            $method = strtoupper((string) ($entry['method'] ?? 'GET'));
                            $methodBadge = match ($method) {
                                'POST' => 'bg-emerald-100 text-emerald-800',
                                'PUT', 'PATCH' => 'bg-amber-100 text-amber-800',
                                'DELETE' => 'bg-rose-100 text-rose-800',
                                default => 'bg-slate-100 text-slate-600',
                            };
                            $roleLabel = ($entry['actor_role'] ?? '') === 'super_admin' ? 'System Owner' : 'Operator';
                            $roleBadge = ($entry['actor_role'] ?? '') === 'super_admin'
                                ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                : 'bg-amber-50 text-amber-800 border border-amber-200';
                            $timestamp = isset($entry['created_at'])
                                ? \Carbon\Carbon::parse($entry['created_at'])->setTimezone('Asia/Manila')->format('M j, Y h:i:s A')
                                : '—';
                        @endphp
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td class="py-3.5 px-4 whitespace-nowrap font-mono text-xs text-slate-500">
                                {{ $timestamp }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-semibold text-slate-900">{{ $entry['actor_name'] ?? 'Unknown' }}</div>
                                <div class="text-2xs text-slate-500">{{ $entry['actor_email'] ?? '' }}</div>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex px-2 py-0.5 rounded-full text-[10px] font-bold {{ $roleBadge }}">
                                        {{ $roleLabel }}
                                    </span>
                                    @if (! empty($entry['terminal_name']))
                                        <span class="text-[11px] text-slate-500">{{ $entry['terminal_name'] }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-medium text-slate-900">{{ $entry['description'] ?? '—' }}</div>
                                <div class="text-2xs font-mono text-slate-400 mt-0.5">{{ $entry['action'] ?? '' }}</div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="inline-flex px-2 py-0.5 rounded text-[10px] font-bold font-mono {{ $methodBadge }}">
                                    {{ $method }}
                                </span>
                                <span class="block font-mono text-[11px] text-slate-500 mt-1">{{ $entry['path'] ?? '/' }}</span>
                                @if (! empty($entry['ip_address']))
                                    <span class="block font-mono text-[10px] text-slate-400">{{ $entry['ip_address'] }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
