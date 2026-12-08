<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TripController extends Controller
{
    public function index(Request $request): View
    {
        $terminal = $request->user()->terminal;
        abort_if($terminal === null, 403, 'Your account is not linked to a terminal.');

        $status = (string) $request->query('status', '');

        $query = Trip::with(['stop', 'destinationRecord', 'operatingDays'])
            ->forTerminal($terminal->id)
            ->withCount('reservations')
            ->orderBy('departure_time');

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        return view('operator.trips.index', [
            'terminal' => $terminal,
            'trips' => $query->get(),
            'selectedStatus' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        $terminal = $request->user()->terminal;
        abort_if($terminal === null, 403, 'Your account is not linked to a terminal.');

        return view('operator.trips.form', [
            'terminal' => $terminal,
            'trip' => new Trip([
                'capacity' => 13,
                'fare' => 50.00,
                'departure_time' => '07:00',
                'is_active' => true,
            ]),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $terminal = $request->user()->terminal;
        abort_if($terminal === null, 403, 'Your account is not linked to a terminal.');

        $validated = $request->validate([
            'destination' => ['required', 'string', 'max:255'],
            'departure_time' => ['required', 'date_format:H:i'],
            'fare' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'capacity' => ['required', 'integer', 'in:12,13'],
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => ['integer', 'between:1,7'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $trip = DB::transaction(function () use ($terminal, $validated, $request) {
            $trip = Trip::create([
                'stop_id' => $terminal->id,
                'destination_id' => Destination::resolveId($validated['destination']),
                'departure_time' => $validated['departure_time'].':00',
                'fare' => $validated['fare'],
                'capacity' => $validated['capacity'],
                'is_active' => $request->boolean('is_active'),
            ]);

            $trip->syncOperatingDays($validated['days_of_week']);

            return $trip->load(['destinationRecord', 'operatingDays']);
        });

        return redirect()->route('operator.trips.index')
            ->with('success', "Trip to '{$trip->destination}' created successfully.");
    }

    public function edit(Request $request, Trip $trip): View
    {
        $this->ensureOwned($request, $trip);

        $terminal = $request->user()->terminal;

        return view('operator.trips.form', [
            'terminal' => $terminal,
            'trip' => $trip->loadMissing(['destinationRecord', 'operatingDays'])->loadCount('reservations'),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Trip $trip): RedirectResponse
    {
        $this->ensureOwned($request, $trip);

        $validated = $request->validate([
            'destination' => ['required', 'string', 'max:255'],
            'departure_time' => ['required', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'fare' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'capacity' => ['required', 'integer', 'in:12,13'],
            'days_of_week' => ['required', 'array', 'min:1'],
            'days_of_week.*' => ['integer', 'between:1,7'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $timeStr = $validated['departure_time'];
        if (strlen($timeStr) === 5) {
            $timeStr .= ':00';
        }

        DB::transaction(function () use ($trip, $validated, $timeStr, $request) {
            $trip->update([
                'destination_id' => Destination::resolveId($validated['destination']),
                'departure_time' => $timeStr,
                'fare' => $validated['fare'],
                'capacity' => $validated['capacity'],
                'is_active' => $request->boolean('is_active'),
            ]);

            $trip->syncOperatingDays($validated['days_of_week']);
        });

        $trip->load(['destinationRecord', 'operatingDays']);

        return redirect()->route('operator.trips.index')
            ->with('success', "Trip to '{$trip->destination}' updated successfully.");
    }

    public function destroy(Request $request, Trip $trip): RedirectResponse
    {
        $this->ensureOwned($request, $trip);

        $trip->loadMissing('destinationRecord');
        $dest = $trip->destination;
        $trip->delete();

        return redirect()->route('operator.trips.index')
            ->with('success', "Trip to '{$dest}' and all its reservations were deleted.");
    }

    private function ensureOwned(Request $request, Trip $trip): void
    {
        abort_unless($trip->stop_id === $request->user()->terminal_id, 404);
    }
}
