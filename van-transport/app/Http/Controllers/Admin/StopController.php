<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use App\Models\Stop;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StopController extends Controller
{
    public function index(): View
    {
        $stops = Stop::withCount(['trips'])->orderBy('name')->get();

        $reservationCounts = Reservation::query()
            ->join('trips', 'reservations.trip_id', '=', 'trips.id')
            ->selectRaw('trips.stop_id, COUNT(reservations.id) as total')
            ->groupBy('trips.stop_id')
            ->pluck('total', 'trips.stop_id');

        $stops->each(function (Stop $stop) use ($reservationCounts) {
            $stop->reservations_count = (int) ($reservationCounts[$stop->id] ?? 0);
        });

        return view('admin.stops.index', [
            'stops' => $stops,
        ]);
    }

    public function create(): View
    {
        return view('admin.stops.form', [
            'stop' => new Stop([
                'latitude' => 13.8850,
                'longitude' => 122.2615,
            ]),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:stops,name'],
            'description' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $stop = Stop::create($validated);

        return redirect()->route('admin.stops.index')
            ->with('success', "Stop '{$stop->name}' created successfully.");
    }

    public function edit(Stop $stop): View
    {
        $stop->loadCount(['trips']);

        return view('admin.stops.form', [
            'stop' => $stop,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Stop $stop): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:stops,name,' . $stop->id],
            'description' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $stop->update($validated);

        return redirect()->route('admin.stops.index')
            ->with('success', "Stop '{$stop->name}' updated successfully.");
    }

    public function destroy(Stop $stop): RedirectResponse
    {
        $name = $stop->name;
        $stop->delete();

        return redirect()->route('admin.stops.index')
            ->with('success', "Stop '{$name}' and its associated trips/reservations were deleted.");
    }
}
