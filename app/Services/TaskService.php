<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TaskService
{
    public function __construct(
        private readonly OverdueServiceClient $overdueService
    ) {}

    public function listAllTasks(array $filters = []): Collection
    {
        $this->overdueService->syncOverdueIfStale();

        $query = Task::query()
            ->with(['project:id,name', 'assignee:id,name,email,role', 'closer:id,name,email,role']);

        if (! empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', strtoupper($filters['status']));
        }

        if (! empty($filters['priority'])) {
            $query->where('priority', strtoupper($filters['priority']));
        }

        if (! empty($filters['assigned_to'])) {
            $query->where('assigned_to', $filters['assigned_to']);
        }

        return $query
            ->orderByRaw("CASE status WHEN 'OVERDUE' THEN 1 WHEN 'IN_PROGRESS' THEN 2 WHEN 'TODO' THEN 3 WHEN 'DONE' THEN 4 WHEN 'CLOSED' THEN 5 ELSE 6 END")
            ->orderBy('due_date')
            ->get();
    }

    public function listUserTasks(User $user, array $filters = []): Collection
    {
        $this->overdueService->syncOverdueIfStale();

        $query = Task::query()
            ->with(['project:id,name', 'assignee:id,name,email,role', 'closer:id,name,email,role'])
            ->where('assigned_to', $user->id);

        if (! empty($filters['status'])) {
            $query->where('status', strtoupper($filters['status']));
        }

        if (! empty($filters['priority'])) {
            $query->where('priority', strtoupper($filters['priority']));
        }

        if (! empty($filters['project_id'])) {
            $query->where('project_id', $filters['project_id']);
        }

        return $query
            ->orderByRaw("CASE status WHEN 'OVERDUE' THEN 1 WHEN 'IN_PROGRESS' THEN 2 WHEN 'TODO' THEN 3 WHEN 'DONE' THEN 4 WHEN 'CLOSED' THEN 5 ELSE 6 END")
            ->orderBy('due_date')
            ->get();
    }

    public function getTask(Task $task, User $user): Task
    {
        $this->overdueService->syncOverdueIfStale();
        $task->refresh();

        if (! $user->isAdmin() && (int) $task->assigned_to !== (int) $user->id) {
            throw new AccessDeniedHttpException('You can only view tasks assigned to you.');
        }

        return $task->load(['project', 'assignee', 'creator', 'closer']);
    }

    public function createTask(array $data, User $creator): Task
    {
        $dueDate = Carbon::parse($data['due_date']);
        $status = $data['status'] ?? Task::STATUS_TODO;

        if ($dueDate->isPast() && $status !== Task::STATUS_DONE) {
            $status = Task::STATUS_OVERDUE;
        }

        $task = Task::create([
            'project_id' => $data['project_id'],
            'assigned_to' => $data['assigned_to'],
            'created_by' => $creator->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'status' => $status,
            'priority' => $data['priority'],
            'due_date' => $dueDate,
        ]);

        return $task->load(['project', 'assignee', 'creator', 'closer']);
    }

    public function updateTask(Task $task, array $data, User $actor): Task
    {
        $this->overdueService->syncOverdueTasks();
        $task->refresh();

        if ($task->status === Task::STATUS_CLOSED) {
            throw new HttpException(422, 'Closed tasks cannot be edited.');
        }

        if (isset($data['status']) && $data['status'] !== $task->status) {
            $this->assertValidStatusTransition($task, $data['status'], $actor);
        }

        $updatePayload = collect($data)->only([
            'project_id',
            'assigned_to',
            'title',
            'description',
            'status',
            'priority',
            'due_date',
        ])->toArray();

        if (isset($updatePayload['due_date'])) {
            $updatePayload['due_date'] = Carbon::parse($updatePayload['due_date']);
        }

        $effectiveStatus = $updatePayload['status'] ?? $task->status;
        $effectiveDue = $updatePayload['due_date'] ?? $task->due_date;

        if (
            $effectiveDue instanceof Carbon
            && $effectiveDue->isPast()
            && ! in_array($effectiveStatus, [Task::STATUS_DONE, Task::STATUS_CLOSED], true)
        ) {
            $updatePayload['status'] = Task::STATUS_OVERDUE;
        }

        if (($updatePayload['status'] ?? null) === Task::STATUS_CLOSED) {
            $updatePayload['closed_at'] = now();
            $updatePayload['closed_by'] = $actor->id;
        }

        $task->update($updatePayload);

        return $task->fresh(['project', 'assignee', 'creator', 'closer']);
    }

    public function updateTaskStatus(Task $task, string $newStatus, User $actor): Task
    {
        if (! $actor->isAdmin() && (int) $task->assigned_to !== (int) $actor->id) {
            throw new AccessDeniedHttpException('You can only update the status of tasks assigned to you.');
        }

        $delegated = $this->overdueService->updateTaskStatus($task, $newStatus, $actor);

        if ($delegated !== null) {
            return $task->fresh(['project', 'assignee', 'creator', 'closer']);
        }

        $this->overdueService->syncOverdueLocally();
        $task->refresh();

        $this->assertValidStatusTransition($task, $newStatus, $actor);

        $attributes = ['status' => $newStatus];
        if ($newStatus === Task::STATUS_CLOSED) {
            $attributes['closed_at'] = now();
            $attributes['closed_by'] = $actor->id;
        }

        $task->update($attributes);

        return $task->fresh(['project', 'assignee', 'creator', 'closer']);
    }

    public function closeOverdueTask(Task $task, User $actor): Task
    {
        if (! $actor->isAdmin()) {
            throw new AccessDeniedHttpException('Only Admins can close overdue tasks.');
        }

        $delegated = $this->overdueService->closeOverdueTask($task, $actor);

        if ($delegated !== null) {
            return $task->fresh(['project', 'assignee', 'creator', 'closer']);
        }

        $this->overdueService->syncOverdueLocally();
        $task->refresh();

        if ($task->status !== Task::STATUS_OVERDUE) {
            throw new HttpException(422, "Only overdue tasks can be closed. Current status: {$task->status}.");
        }

        $task->update([
            'status' => Task::STATUS_CLOSED,
            'closed_at' => now(),
            'closed_by' => $actor->id,
        ]);

        return $task->fresh(['project', 'assignee', 'creator', 'closer']);
    }

    public function deleteTask(Task $task): void
    {
        $task->delete();
    }

    private function assertValidStatusTransition(Task $task, string $newStatus, User $actor): void
    {
        if ($task->status === Task::STATUS_CLOSED) {
            throw new HttpException(422, 'Closed tasks cannot be modified.');
        }

        if ($task->status === Task::STATUS_OVERDUE) {
            if ($newStatus === Task::STATUS_IN_PROGRESS) {
                throw new HttpException(422, 'Overdue tasks cannot return to IN_PROGRESS.');
            }

            if ($newStatus === Task::STATUS_CLOSED && ! $actor->isAdmin()) {
                throw new AccessDeniedHttpException('Only Admins can close overdue tasks.');
            }
        }

        if ($newStatus === Task::STATUS_CLOSED && ! $actor->isAdmin()) {
            throw new AccessDeniedHttpException('Only Admins can close tasks.');
        }
    }
}
