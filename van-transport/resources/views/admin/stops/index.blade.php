@extends('layouts.admin')

@section('title', 'Manage Van Stops')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Van Stops in Lopez</h1>
            <p class="text-xs text-slate-500 mt-1">
                Configure pickup and departure locations for commuters.
            </p>
        </div>

        <a href="{{ route('admin.stops.create') }}" class="inline-flex items-center px-4 py-2 rounded-xl bg-amber-500 text-white font-semibold text-xs hover:bg-amber-600 transition shadow-xs">
            + Add New Stop
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead>
                    <tr class="text-xs uppercase font-semibold tracking-wider text-slate-400 bg-slate-50/60">
                        <th class="py-3 px-4">Stop Name</th>
                        <th class="py-3 px-4">Description</th>
                        <th class="py-3 px-4">Coordinates</th>
                        <th class="py-3 px-4">Routes</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($stops as $stop)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-4 px-4 font-bold text-slate-900">
                                {{ $stop->name }}
                            </td>
                            <td class="py-4 px-4 text-xs text-slate-500 max-w-xs truncate">
                                {{ $stop->description ?: '—' }}
                            </td>
                            <td class="py-4 px-4 font-mono text-xs text-slate-600">
                                {{ number_format($stop->latitude, 4) }}, {{ number_format($stop->longitude, 4) }}
                            </td>
                            <td class="py-4 px-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-slate-100 text-slate-700">
                                    {{ $stop->trips_count }} routes
                                </span>
                            </td>
                            <td class="py-4 px-4 text-right space-x-2">
                                <a
                                    href="{{ route('admin.stops.edit', $stop->id) }}"
                                    class="inline-flex items-center px-2.5 py-1 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                                >
                                    Edit
                                </a>

                                <form
                                    action="{{ route('admin.stops.destroy', $stop->id) }}"
                                    method="POST"
                                    class="inline-block"
                                    onsubmit="return confirm('WARNING: Deleting \'{{ addslashes($stop->name) }}\' will permanently delete {{ $stop->trips_count }} trip(s) and {{ $stop->reservations_count ?? 0 }} reservation(s) associated with it! Are you sure you want to proceed?');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="inline-flex items-center px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition cursor-pointer"
                                    >
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-500 text-sm">
                                No stops registered yet. Click "+ Add New Stop" above.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
