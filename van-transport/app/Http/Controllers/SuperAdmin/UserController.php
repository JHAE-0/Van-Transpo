<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $users = User::with('roleRecord')
            ->forRole(Role::STUDENT)
            ->withCount('reservations')
            ->when($search !== '', function ($query) use ($search) {
                $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                $query->where(function ($inner) use ($pattern) {
                    $inner->whereRaw('first_name ILIKE ?', [$pattern])
                        ->orWhereRaw('last_name ILIKE ?', [$pattern])
                        ->orWhereRaw('phone ILIKE ?', [$pattern]);
                });
            })
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        return view('system.users.index', [
            'users' => $users,
            'search' => $search,
        ]);
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $this->ensureStudent($user);

        $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $user->is_active = $request->boolean('is_active');
        $user->save();

        $state = $user->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "Commuter account '{$user->name}' was {$state}.");
    }

    public function updatePhone(Request $request, User $user): RedirectResponse
    {
        $this->ensureStudent($user);

        $request->merge([
            'phone' => User::normalizePhone((string) $request->input('phone')),
        ]);

        $validated = $request->validate([
            'phone' => [
                'required',
                'string',
                'regex:/^09\d{9}$/',
                Rule::unique('users', 'phone')->ignore($user->id)->where(
                    fn ($query) => $query->where('role_id', Role::idFor(Role::STUDENT))
                ),
            ],
        ], [
            'phone.regex' => 'Enter a valid Philippine mobile number (e.g. 09123456789).',
            'phone.unique' => 'A student account with this mobile number already exists.',
        ]);

        $user->phone = $validated['phone'];
        $user->save();

        return back()->with('success', "Contact number for '{$user->name}' was updated.");
    }

    public function updatePassword(Request $request, User $user): RedirectResponse
    {
        $this->ensureStudent($user);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->password = $validated['password'];
        $user->save();

        return back()->with('success', "Password for '{$user->name}' was reset.");
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->ensureStudent($user);

        $name = $user->name;
        $user->delete();

        return redirect()->route('system.users.index')
            ->with('success', "Commuter account '{$name}' was deleted.");
    }

    private function ensureStudent(User $user): void
    {
        abort_unless($user->isStudent(), 404);
    }
}
