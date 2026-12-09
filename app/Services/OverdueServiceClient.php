<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpException;

class OverdueServiceClient
{
    private string $baseUrl;
    private string $serviceKey;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = (string) config('services.django_overdue.url', '');
        $this->serviceKey = (string) config('services.django_overdue.key', '');
        $this->timeout = (int) config('services.django_overdue.timeout', 5);
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl !== '';
    }

    /**
     * Run overdue sync at most once per TTL window during read endpoints
     * to avoid redundant cross-service HTTP round-trips on every page load.
     */
    public function syncOverdueIfStale(int $ttlSeconds = 60): array
    {
        if (app()->environment('testing')) {
            return $this->syncOverdueTasks();
        }

        if (Cache::has('taskflow_overdue_synced')) {
            return ['updated_count' => 0, 'source' => 'cached'];
        }

        $result = $this->syncOverdueTasks();
        Cache::put('taskflow_overdue_synced', true, $ttlSeconds);

        return $result;
    }

    /**
     * Trigger Django overdue detection to mark past-due non-DONE tasks as OVERDUE.
     * Falls back to local database sync if Django service is unavailable.
     */
    public function syncOverdueTasks(): array
    {
        $result = null;

        if ($this->isConfigured()) {
            try {
                $response = Http::timeout($this->timeout)
                    ->withHeaders($this->headers())
                    ->post("{$this->baseUrl}/api/overdue/sync/");

                if ($response->successful()) {
                    $result = $response->json('data', ['updated_count' => 0, 'source' => 'django']);
                } else {
                    Log::warning('Django overdue sync returned non-2xx status.', [
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);
                }
            } catch (ConnectionException $e) {
                Log::warning('Django overdue service unreachable during sync; falling back to local sync.', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $result ??= $this->syncOverdueLocally();
        Cache::put('taskflow_overdue_synced', true, 60);

        return $result;
    }

    /**
     * Delegate overdue status transition checks & updates to Django when configured.
     * Returns null if Django is not configured or unreachable (allowing local enforcement).
     */
    public function updateTaskStatus(Task $task, string $newStatus, User $actor): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->headers($actor))
                ->patch("{$this->baseUrl}/api/overdue/tasks/{$task->id}/status/", [
                    'status' => $newStatus,
                ]);

            if ($response->successful()) {
                return $response->json('data');
            }

            if ($response->status() >= 500) {
                Log::warning('Django overdue service returned 5xx during status update; falling back locally.', [
                    'status' => $response->status(),
                ]);

                return null;
            }

            $message = $response->json('message') ?? 'Status update rejected by overdue service.';
            throw new HttpException($response->status(), $message);
        } catch (ConnectionException $e) {
            Log::warning('Django overdue service unreachable during status update; enforcing rules locally.', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Delegate Admin closing an overdue task to Django when configured.
     * Returns null if Django is not configured or unreachable (allowing local enforcement).
     */
    public function closeOverdueTask(Task $task, User $actor): ?array
    {
        if (! $this->isConfigured()) {
            return null;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->headers($actor))
                ->post("{$this->baseUrl}/api/overdue/tasks/{$task->id}/close/");

            if ($response->successful()) {
                return $response->json('data');
            }

            if ($response->status() >= 500) {
                Log::warning('Django overdue service returned 5xx during close; falling back locally.', [
                    'status' => $response->status(),
                ]);

                return null;
            }

            $message = $response->json('message') ?? 'Failed to close overdue task.';
            throw new HttpException($response->status(), $message);
        } catch (ConnectionException $e) {
            Log::warning('Django overdue service unreachable during close; enforcing rules locally.', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function syncOverdueLocally(): array
    {
        $updatedCount = Task::query()
            ->whereIn('status', [Task::STATUS_TODO, Task::STATUS_IN_PROGRESS])
            ->where('due_date', '<', now())
            ->update([
                'status' => Task::STATUS_OVERDUE,
                'updated_at' => now(),
            ]);

        return [
            'updated_count' => $updatedCount,
            'source' => 'local-fallback',
        ];
    }

    private function headers(?User $actor = null): array
    {
        $headers = [
            'Accept' => 'application/json',
            'X-Service-Key' => $this->serviceKey,
        ];

        if ($actor) {
            $headers['X-Actor-Id'] = (string) $actor->id;
            $headers['X-Actor-Role'] = $actor->role;
        }

        return $headers;
    }
}
