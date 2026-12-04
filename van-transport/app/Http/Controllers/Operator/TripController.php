<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TripController extends Controller
{
    public function index(Request $request): View
    {
        $terminal = $request->user()->terminal;
        abort_if($terminal === null, 403, 'Your account is not linked to a terminal.');

        $status = (string) $request->query('status', '');

        $query = Trip::with('stop')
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
                'days_of_week' => [1, 2, 3, 4, 5, 6, 7],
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

        $validated['stop_id'] = $terminal->id;
        $validated['departure_time'] = $validated['departure_time'].':00';
        $validated['is_active'] = $request->boolean('is_active');
        $validated['days_of_week'] = array_map('intval', $validated['days_of_week']);
        sort($validated['days_of_week']);

        $trip = Trip::create($validated);

        return redirect()->route('operator.trips.index')
            ->with('success', "Trip to '{$trip->destination}' created successfully.");
    }

    public function edit(Request $request, Trip $trip): View
    {
        $this->ensureOwned($request, $trip);

        $terminal = $request->user()->terminal;

        return view('operator.trips.form', [
            'terminal' => $terminal,
            'trip' => $trip->loadCount('reservations'),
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
        $validated['departure_time'] = $timeStr;
        $validated['is_active'] = $request->boolean('is_active');
        $validated['days_of_week'] = array_map('intval', $validated['days_of_week']);
        sort($validated['days_of_week']);

        $trip->update($validated);

        return redirect()->route('operator.trips.index')
            ->with('success', "Trip to '{$trip->destination}' updated successfully.");
    }

    public function destroy(Request $request, Trip $trip): RedirectResponse
    {
        $this->ensureOwned($request, $trip);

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
