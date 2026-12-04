<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;

class ActivityLogService
{
    public function logPath(): string
    {
        return (string) config('transport.audit_log_path', storage_path('app/private/audit_logs.jsonl'));
    }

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

        $entry = [
            'id' => bin2hex(random_bytes(8)),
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
            'created_at' => now()->setTimezone('Asia/Manila')->toIso8601String(),
        ];

        $logFile = $this->logPath();
        File::ensureDirectoryExists(dirname($logFile));

        $encoded = json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded !== false) {
            file_put_contents($logFile, $encoded.PHP_EOL, FILE_APPEND | LOCK_EX);
        }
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
        $logFile = $this->logPath();

        if (! File::exists($logFile)) {
            return collect();
        }

        $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false || $lines === []) {
            return collect();
        }

        $needle = mb_strtolower(trim($search));
        $results = [];

        foreach (array_reverse($lines) as $line) {
            $decoded = json_decode($line, true);
            if (! is_array($decoded)) {
                continue;
            }

            if ($actorRole !== null && $actorRole !== '' && ($decoded['actor_role'] ?? null) !== $actorRole) {
                continue;
            }

            if ($terminalId !== null && (int) ($decoded['terminal_id'] ?? 0) !== $terminalId) {
                continue;
            }

            $method = strtoupper((string) ($decoded['method'] ?? 'GET'));
            if ($activityType === 'changes' && $method === 'GET') {
                continue;
            }
            if ($activityType === 'views' && $method !== 'GET') {
                continue;
            }

            if ($needle !== '') {
                $haystack = mb_strtolower(implode(' ', array_filter([
                    (string) ($decoded['actor_name'] ?? ''),
                    (string) ($decoded['actor_email'] ?? ''),
                    (string) ($decoded['terminal_name'] ?? ''),
                    (string) ($decoded['action'] ?? ''),
                    (string) ($decoded['description'] ?? ''),
                    (string) ($decoded['path'] ?? ''),
                ])));

                if (! str_contains($haystack, $needle)) {
                    continue;
                }
            }

            $results[] = $decoded;
            if (count($results) >= $limit) {
                break;
            }
        }

        return collect($results);
    }

    public function clear(): void
    {
        $logFile = $this->logPath();

        if (File::exists($logFile)) {
            File::delete($logFile);
        }
    }
}
