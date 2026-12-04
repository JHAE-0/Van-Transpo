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
        $resolvedTerminalName = $terminalName;

        if ($resolvedTerminalName === null && $resolvedTerminalId !== null && $actor->relationLoaded('terminal')) {
            $resolvedTerminalName = $actor->terminal?->name;
        }

        ActivityLog::create([
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'actor_email' => $actor->email,
            'actor_role' => $actor->role,
            'terminal_id' => $resolvedTerminalId,
            'terminal_name' => $resolvedTerminalName,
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
            ->when($actorRole !== null && $actorRole !== '', fn ($query) => $query->where('actor_role', $actorRole))
            ->when($terminalId !== null, fn ($query) => $query->where('terminal_id', $terminalId))
            ->when($activityType === 'changes', fn ($query) => $query->where('method', '!=', 'GET'))
            ->when($activityType === 'views', fn ($query) => $query->where('method', 'GET'))
            ->when($needle !== '', fn ($query) => $this->applySearch($query, $needle))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return $logs->map(fn (ActivityLog $log) => [
            'id' => $log->id,
            'actor_id' => $log->actor_id,
            'actor_name' => $log->actor_name,
            'actor_email' => $log->actor_email,
            'actor_role' => $log->actor_role,
            'terminal_id' => $log->terminal_id,
            'terminal_name' => $log->terminal_name,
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

        $columns = ['actor_name', 'actor_email', 'terminal_name', 'action', 'description', 'path'];

        $query->where(function ($query) use ($columns, $pattern) {
            foreach ($columns as $column) {
                $query->orWhereRaw("{$column} ILIKE ?", [$pattern]);
            }
        });
    }
}
