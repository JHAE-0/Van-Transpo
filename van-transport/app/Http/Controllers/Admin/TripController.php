<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Stop;
use App\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TripController extends Controller
{
    public function index(Request $request): View
    {
        $stopId = $request->query('stop_id');
        $stopId = is_numeric($stopId) ? (int) $stopId : null;
        $status = (string) $request->query('status', '');

        $query = Trip::with('stop')
            ->withCount('reservations')
            ->orderBy('stop_id')
            ->orderBy('departure_time');

        if ($stopId !== null) {
            $query->where('stop_id', $stopId);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $trips = $query->get();
        $stops = Stop::orderBy('name')->get();

        return view('admin.trips.index', [
            'trips' => $trips,
            'stops' => $stops,
            'selectedStopId' => $stopId,
            'selectedStatus' => $status,
        ]);
    }

    public function create(): View
    {
        $stops = Stop::orderBy('name')->get();

        return view('admin.trips.form', [
            'trip' => new Trip([
                'capacity' => 14,
                'fare' => 50.00,
                'departure_time' => '07:00',
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
                'is_active' => true,
            ]),
            'stops' => $stops,
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'stop_id' => ['required', 'integer', 'exists:stops,id'],
            'destination' => ['required', 'string', 'max:255'],
            'departure_time' => ['required', 'date_format:H:i'],
            'fare' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => ['integer', 'between:1,7'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $validated['departure_time'] = $validated['departure_time'] . ':00';
        $validated['is_active'] = $request->boolean('is_active');
        $validated['days_of_week'] = array_map('intval', $validated['days_of_week']);
        sort($validated['days_of_week']);

        $trip = Trip::create($validated);

        return redirect()->route('admin.trips.index')
            ->with('success', "Trip to '{$trip->destination}' created successfully.");
    }

    public function edit(Trip $trip): View
    {
        $stops = Stop::orderBy('name')->get();
        $trip->loadCount('reservations');

        return view('admin.trips.form', [
            'trip' => $trip,
            'stops' => $stops,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Trip $trip): RedirectResponse
    {
        $validated = $request->validate([
            'stop_id' => ['required', 'integer', 'exists:stops,id'],
            'destination' => ['required', 'string', 'max:255'],
            'departure_time' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'fare' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => ['integer', 'between:1,7'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $timeStr = $validated['departure_time'];
        if (strlen($timeStr) === 5) {
            $timeStr .= ':00';
        }
        $validated['departure_time'] = $timeStr;
        $validated['is_active'] = $request->boolean('is_active');
        $validated['days_of_week'] = array_map('intval', $validated['days_of_week']);
        sort($validated['days_of_week']);

        $trip->update($validated);

        return redirect()->route('admin.trips.index')
            ->with('success', "Trip to '{$trip->destination}' updated successfully.");
    }

    public function destroy(Trip $trip): RedirectResponse
    {
        $dest = $trip->destination;
        $trip->delete();

        return redirect()->route('admin.trips.index')
            ->with('success', "Trip to '{$dest}' and all its reservations were deleted.");
    }
}
