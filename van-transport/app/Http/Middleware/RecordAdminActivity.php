<?php

namespace App\Http\Middleware;

use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use App\Services\ActivityLogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordAdminActivity
{
    public function __construct(private readonly ActivityLogService $activityLog) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $route = $request->route();
        $routeName = $route?->getName() ?? '';

        $targetContext = $this->captureTargetContext($request, $user);

        $response = $next($request);

        if (! $user || (! $user->isSuperAdmin() && ! $user->isOperator())) {
            return $response;
        }

        if (in_array($routeName, ['system.logs', 'operator.logs'], true)) {
            return $response;
        }

        if ($response->getStatusCode() >= 400 || ($request->hasSession() && $request->session()->has('errors'))) {
            return $response;
        }

        if ($routeName === 'operator.terminal.setup.store') {
            $freshOperator = $user->fresh(['terminal']);
            $targetContext['terminal_id'] = $freshOperator?->terminal_id;
            $targetContext['terminal_name'] = $freshOperator?->terminal?->name;
        }

        [$description, $terminalId, $terminalName] = $this->describeAction(
            $request,
            $user,
            $routeName,
            $targetContext
        );

        $this->activityLog->record(
            actor: $user,
            action: $routeName !== '' ? $routeName : strtolower($request->method()).'.'.trim($request->path(), '/'),
            description: $description,
            method: $request->method(),
            path: '/'.ltrim($request->path(), '/'),
            terminalId: $terminalId,
            terminalName: $terminalName,
            ipAddress: $request->ip(),
        );

        return $response;
    }

    /**
     * Capture model details before mutating/delete controllers execute.
     *
     * @return array<string, mixed>
     */
    private function captureTargetContext(Request $request, ?User $user): array
    {
        $route = $request->route();
        $context = [
            'terminal_id' => $user?->terminal_id,
            'terminal_name' => $user?->terminal?->name,
        ];

        $operatorParam = $route?->parameter('operator');
        if ($operatorParam instanceof User) {
            $operatorParam->loadMissing('terminal');
            $context['operator_name'] = $operatorParam->name;
            $context['operator_email'] = $operatorParam->email;
            $context['terminal_id'] = $operatorParam->terminal_id;
            $context['terminal_name'] = $operatorParam->terminal?->name;
        }

        $userParam = $route?->parameter('user');
        if ($userParam instanceof User) {
            $context['target_user_name'] = $userParam->name;
        }

        $tripParam = $route?->parameter('trip');
        if ($tripParam instanceof Trip) {
            $tripParam->loadMissing('destinationRecord');
            $context['trip_id'] = $tripParam->id;
            $context['trip_destination'] = $tripParam->destination;
        }

        $reservationParam = $route?->parameter('reservation');
        if ($reservationParam instanceof Reservation) {
            $context['reservation_code'] = $reservationParam->code;
        }

        return $context;
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array{0: string, 1: ?int, 2: ?string}
     */
    private function describeAction(Request $request, User $user, string $routeName, array $context): array
    {
        $terminalId = isset($context['terminal_id']) ? (int) $context['terminal_id'] : $user->terminal_id;
        $terminalName = $context['terminal_name'] ?? $user->terminal?->name;

        $operatorName = (string) ($context['operator_name'] ?? $request->input('name', 'operator'));
        $targetUserName = (string) ($context['target_user_name'] ?? 'user');
        $tripDestination = (string) ($request->input('destination') ?? $context['trip_destination'] ?? 'trip');

        $description = match ($routeName) {
            'system.operators.index' => 'Viewed Terminal Operators console',
            'system.operators.approve' => "Approved terminal operator '{$operatorName}'",
            'system.operators.reject' => "Declined terminal operator request for '{$operatorName}'",
            'system.operators.update_terminal' => "Updated terminal assignment for '{$operatorName}'",
            'system.operators.update_status' => ($request->boolean('is_active') ? 'Activated' : 'Deactivated')." terminal operator '{$operatorName}'",
            'system.operators.update_phone' => "Updated contact number for terminal operator '{$operatorName}' to {$request->input('phone')}",
            'system.operators.update_password' => "Reset password for terminal operator '{$operatorName}'",
            'system.operators.destroy' => "Deleted terminal operator '{$operatorName}'",
            'system.users.index' => 'Viewed Commuter Users console',
            'system.users.update_status' => ($request->boolean('is_active') ? 'Activated' : 'Deactivated')." commuter account '{$targetUserName}'",
            'system.users.update_phone' => "Updated contact number for commuter '{$targetUserName}' to {$request->input('phone')}",
            'system.users.update_password' => "Reset password for commuter '{$targetUserName}'",
            'system.users.destroy' => "Deleted commuter account '{$targetUserName}'",
            'operator.dashboard' => 'Viewed Operator Dashboard',
            'operator.terminal.setup' => 'Opened Terminal Setup page',
            'operator.terminal.setup.store' => "Configured terminal '".($terminalName ?? 'Terminal')."' during setup",
            'operator.terminal.edit' => 'Opened My Terminal settings',
            'operator.terminal.update' => "Updated terminal details for '{$request->input('name')}'",
            'operator.trips.index' => 'Viewed Trips & Schedules',
            'operator.trips.create' => 'Opened Create Trip form',
            'operator.trips.store' => "Created trip to '{$tripDestination}' ({$request->input('departure_time')})",
            'operator.trips.edit' => "Opened Edit Trip form for '{$tripDestination}'",
            'operator.trips.update' => "Updated trip to '{$tripDestination}'",
            'operator.trips.destroy' => "Deleted trip '{$tripDestination}'",
            'operator.reservations.index' => 'Viewed Van Boarding Lists',
            'operator.reservations.update_status' => 'Updated reservation '.($context['reservation_code'] ?? '')." status to '{$request->input('status')}'",
            default => strtoupper($request->method()).' /'.ltrim($request->path(), '/'),
        };

        return [$description, $terminalId, $terminalName];
    }
}
