<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ActivityLogService
{
    public function record(
        User $actor,
        string $action,
        string $description,
        string $method = 'POST',
        string $path = '/',
        ?int $terminalId = null,
        ?string $terminalName = null,
        ?string $ipAddress = null
    ): void {
        $resolvedTerminalId = $terminalId ?? $actor->terminal_id;

        ActivityLog::create([
            'actor_id' => $actor->id,
            'terminal_id' => $resolvedTerminalId,
            'action' => $action,
            'description' => $description,
            'method' => strtoupper($method),
            'path' => $path,
            'ip_address' => $ipAddress,
            'created_at' => now(),
        ]);
    }

    /**
     * Retrieve newest-first activity log entries matching the given filters.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function query(
        ?string $actorRole = null,
        ?int $terminalId = null,
        ?string $activityType = null,
        string $search = '',
        int $limit = 200
    ): Collection {
        $needle = trim($search);

        $logs = ActivityLog::query()
            ->with(['actor.roleRecord', 'terminal'])
            ->when(
                $actorRole !== null && $actorRole !== '',
                fn (Builder $query) => $query->whereHas('actor.roleRecord', fn (Builder $roleQuery) => $roleQuery->where('name', $actorRole))
            )
            ->when($terminalId !== null, fn (Builder $query) => $query->where('terminal_id', $terminalId))
            ->when($activityType === 'changes', fn (Builder $query) => $query->where('method', '!=', 'GET'))
            ->when($activityType === 'views', fn (Builder $query) => $query->where('method', 'GET'))
            ->when($needle !== '', fn (Builder $query) => $this->applySearch($query, $needle))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return $logs->map(fn (ActivityLog $log) => [
            'id' => $log->id,
            'actor_id' => $log->actor_id,
            'actor_name' => $log->actor?->name,
            'actor_email' => $log->actor?->email,
            'actor_role' => $log->actor?->role,
            'terminal_id' => $log->terminal_id,
            'terminal_name' => $log->terminal?->name,
            'action' => $log->action,
            'description' => $log->description,
            'method' => $log->method,
            'path' => $log->path,
            'ip_address' => $log->ip_address,
            'created_at' => $log->created_at?->toIso8601String(),
        ])->values();
    }

    public function clear(): void
    {
        ActivityLog::query()->delete();
    }

    private function applySearch(Builder $query, string $needle): void
    {
        $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $needle).'%';

        $query->where(function (Builder $query) use ($pattern) {
            foreach (['action', 'description', 'path'] as $column) {
                $query->orWhereRaw("{$column} ILIKE ?", [$pattern]);
            }

            $query->orWhereHas('actor', function (Builder $actorQuery) use ($pattern) {
                $actorQuery->where(function (Builder $inner) use ($pattern) {
                    $inner->whereRaw('first_name ILIKE ?', [$pattern])
                        ->orWhereRaw('last_name ILIKE ?', [$pattern])
                        ->orWhereRaw('email ILIKE ?', [$pattern]);
                });
            });

            $query->orWhereHas('terminal', function (Builder $terminalQuery) use ($pattern) {
                $terminalQuery->whereRaw('name ILIKE ?', [$pattern]);
            });
        });
    }
}
