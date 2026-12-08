<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\OperatorRequest;
use App\Models\Role;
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
        $allOperators = User::with(['terminal', 'operatorRequest.reviewer', 'roleRecord'])
            ->forRole(Role::OPERATOR)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $pendingRequests = $allOperators
            ->filter(fn (User $operator) => $operator->operatorRequest?->isPending())
            ->sortByDesc(fn (User $operator) => $operator->created_at?->timestamp ?? 0)
            ->values();

        $rejectedRequests = $allOperators
            ->filter(fn (User $operator) => $operator->operatorRequest?->isRejected())
            ->sortByDesc(fn (User $operator) => $operator->operatorRequest?->reviewed_at?->timestamp ?? 0)
            ->values();

        $operators = $allOperators
            ->filter(fn (User $operator) => ! $operator->operatorRequest || $operator->operatorRequest->isApproved())
            ->values();

        $terminals = Stop::orderBy('name')->get();

        return view('system.operators.index', [
            'pendingRequests' => $pendingRequests,
            'rejectedRequests' => $rejectedRequests,
            'operators' => $operators,
            'terminals' => $terminals,
        ]);
    }

    public function approve(Request $request, User $operator): RedirectResponse
    {
        $this->ensureOperator($operator);

        $operatorRequest = $operator->operatorRequest;
        if (! $operatorRequest || ! $operatorRequest->isPending()) {
            return back()->with('error', 'This operator request is no longer pending approval.');
        }

        DB::transaction(function () use ($request, $operator, $operatorRequest) {
            $operatorRequest->update([
                'status' => OperatorRequest::STATUS_APPROVED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            $operator->is_active = true;
            $operator->save();
        });

        return back()->with('success', "Terminal operator '{$operator->name}' was approved and can now log in.");
    }

    public function reject(Request $request, User $operator): RedirectResponse
    {
        $this->ensureOperator($operator);

        $operatorRequest = $operator->operatorRequest;
        if (! $operatorRequest || ! $operatorRequest->isPending()) {
            return back()->with('error', 'This operator request is no longer pending approval.');
        }

        DB::transaction(function () use ($request, $operator, $operatorRequest) {
            $operatorRequest->update([
                'status' => OperatorRequest::STATUS_REJECTED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            $operator->is_active = false;
            $operator->save();
        });

        return back()->with('success', "Operator registration request for '{$operator->name}' was declined.");
    }

    public function updateTerminal(Request $request, User $operator): RedirectResponse
    {
        $this->ensureOperator($operator);

        $validated = $request->validate([
            'terminal_id' => ['nullable', 'integer', 'exists:stops,id'],
        ]);

        $terminalId = isset($validated['terminal_id']) && $validated['terminal_id'] !== ''
            ? (int) $validated['terminal_id']
            : null;

        $operator->assignTerminal($terminalId);
        $operator->load('terminal');

        if ($terminalId === null) {
            return back()->with('success', "Terminal assignment removed for '{$operator->name}'.");
        }

        return back()->with('success', "Assigned '{$operator->name}' to terminal '{$operator->terminal?->name}'.");
    }

    public function updateStatus(Request $request, User $operator): RedirectResponse
    {
        $this->ensureOperator($operator);

        $request->validate([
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
            'phone' => [
                'required',
                'string',
                'regex:/^09\d{9}$/',
                Rule::unique('users', 'phone')->ignore($operator->id)->where(
                    fn ($query) => $query->where('role_id', Role::idFor(Role::OPERATOR))
                ),
            ],
        ], [
            'phone.regex' => 'Enter a valid Philippine mobile number (e.g. 09123456789).',
            'phone.unique' => 'An operator account with this mobile number already exists.',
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
