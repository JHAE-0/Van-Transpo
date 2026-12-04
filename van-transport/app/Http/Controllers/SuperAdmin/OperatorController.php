<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Stop;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OperatorController extends Controller
{
    public function index(): View
    {
        $operators = User::with('terminal')
            ->where('role', 'operator')
            ->orderBy('name')
            ->get();

        return view('system.operators.index', [
            'operators' => $operators,
        ]);
    }

    public function create(): View
    {
        $terminals = Stop::orderBy('name')->get();

        return view('system.operators.create', [
            'terminals' => $terminals,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'phone' => User::normalizePhone((string) $request->input('phone')),
        ]);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_initial' => ['nullable', 'string', 'max:5', 'regex:/^[A-Za-z]+\.?$/'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^09\d{9}$/', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terminal_mode' => ['required', 'in:existing,new'],
            'terminal_id' => ['nullable', 'required_if:terminal_mode,existing', 'integer', 'exists:stops,id'],
            'terminal_name' => ['nullable', 'required_if:terminal_mode,new', 'string', 'max:255', 'unique:stops,name'],
            'terminal_description' => ['nullable', 'string', 'max:1000'],
            'terminal_latitude' => ['nullable', 'required_if:terminal_mode,new', 'numeric', 'between:-90,90'],
            'terminal_longitude' => ['nullable', 'required_if:terminal_mode,new', 'numeric', 'between:-180,180'],
        ], [
            'middle_initial.regex' => 'Middle initial must contain letters only (e.g. R).',
            'phone.regex' => 'Enter a valid Philippine mobile number (e.g. 09123456789).',
            'phone.unique' => 'An account with this mobile number already exists.',
        ]);

        $fullName = User::formatFullName(
            $validated['first_name'],
            $validated['middle_initial'] ?? null,
            $validated['last_name']
        );

        $operator = DB::transaction(function () use ($validated, $fullName) {
            if ($validated['terminal_mode'] === 'new') {
                $terminal = Stop::create([
                    'name' => $validated['terminal_name'],
                    'description' => $validated['terminal_description'] ?? null,
                    'latitude' => $validated['terminal_latitude'],
                    'longitude' => $validated['terminal_longitude'],
                ]);
            } else {
                $terminal = Stop::findOrFail($validated['terminal_id']);
            }

            return User::create([
                'name' => $fullName,
                'email' => strtolower(trim($validated['email'])),
                'phone' => $validated['phone'],
                'password' => $validated['password'],
                'role' => 'operator',
                'terminal_id' => $terminal->id,
                'is_active' => true,
            ]);
        });

        return redirect()->route('system.operators.index')
            ->with('success', "Terminal operator '{$operator->name}' created successfully.");
    }

    public function updateStatus(Request $request, User $operator): RedirectResponse
    {
        $this->ensureOperator($operator);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $operator->is_active = $request->boolean('is_active');
        $operator->save();

        $state = $operator->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Terminal operator '{$operator->name}' was {$state}.");
    }

    public function updatePhone(Request $request, User $operator): RedirectResponse
    {
        $this->ensureOperator($operator);

        $request->merge([
            'phone' => User::normalizePhone((string) $request->input('phone')),
        ]);

        $validated = $request->validate([
            'phone' => ['required', 'string', 'regex:/^09\d{9}$/', Rule::unique('users', 'phone')->ignore($operator->id)],
        ], [
            'phone.regex' => 'Enter a valid Philippine mobile number (e.g. 09123456789).',
            'phone.unique' => 'An account with this mobile number already exists.',
        ]);

        $operator->phone = $validated['phone'];
        $operator->save();

        return back()->with('success', "Contact number for '{$operator->name}' was updated.");
    }

    public function updatePassword(Request $request, User $operator): RedirectResponse
    {
        $this->ensureOperator($operator);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $operator->password = $validated['password'];
        $operator->save();

        return back()->with('success', "Password for '{$operator->name}' was reset.");
    }

    public function destroy(User $operator): RedirectResponse
    {
        $this->ensureOperator($operator);

        $name = $operator->name;
        $operator->delete();

        return redirect()->route('system.operators.index')
            ->with('success', "Terminal operator '{$name}' was deleted. The terminal and its trips were kept.");
    }

    private function ensureOperator(User $operator): void
    {
        abort_unless($operator->isOperator(), 404);
    }
}
