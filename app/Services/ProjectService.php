<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ProjectService
{
    public function __construct(
        private readonly OverdueServiceClient $overdueService
    ) {}

    public function listProjects(User $user): Collection
    {
        $this->overdueService->syncOverdueIfStale();

        $taskScope = fn ($q) => $user->isAdmin() ? $q : $q->where('assigned_to', $user->id);

        $query = Project::query()
            ->with(['creator'])
            ->withCount([
                'tasks' => $taskScope,
                'tasks as overdue_tasks_count' => fn ($q) => $taskScope($q)->where('status', Task::STATUS_OVERDUE),
                'tasks as done_tasks_count' => fn ($q) => $taskScope($q)->where('status', Task::STATUS_DONE),
            ])
            ->latest();

        if (! $user->isAdmin()) {
            $query->whereHas('tasks', fn ($q) => $q->where('assigned_to', $user->id));
        }

        return $query->get();
    }

    public function getProjectWithTasks(Project $project, User $user): Project
    {
        $this->overdueService->syncOverdueIfStale();

        if (! $user->isAdmin()) {
            $hasAssigned = $project->tasks()->where('assigned_to', $user->id)->exists();
            if (! $hasAssigned) {
                throw new AccessDeniedHttpException('You do not have access to this project.');
            }
        }

        $taskScope = fn ($q) => $user->isAdmin() ? $q : $q->where('assigned_to', $user->id);

        $project->load([
            'creator',
            'tasks' => function ($query) use ($user) {
                if (! $user->isAdmin()) {
                    $query->where('assigned_to', $user->id);
                }

                $query->with(['assignee:id,name,email,role', 'closer:id,name,email,role'])
                    ->orderByRaw("CASE status WHEN 'OVERDUE' THEN 1 WHEN 'IN_PROGRESS' THEN 2 WHEN 'TODO' THEN 3 WHEN 'DONE' THEN 4 WHEN 'CLOSED' THEN 5 ELSE 6 END")
                    ->orderBy('due_date');
            },
        ])->loadCount([
            'tasks' => $taskScope,
            'tasks as overdue_tasks_count' => fn ($q) => $taskScope($q)->where('status', Task::STATUS_OVERDUE),
            'tasks as done_tasks_count' => fn ($q) => $taskScope($q)->where('status', Task::STATUS_DONE),
        ]);

        return $project;
    }

    public function createProject(array $data, User $creator): Project
    {
        $project = Project::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'created_by' => $creator->id,
        ]);

        return $project->load('creator')->loadCount([
            'tasks',
            'tasks as overdue_tasks_count' => fn ($q) => $q->where('status', Task::STATUS_OVERDUE),
            'tasks as done_tasks_count' => fn ($q) => $q->where('status', Task::STATUS_DONE),
        ]);
    }

    public function updateProject(Project $project, array $data): Project
    {
        $project->update([
            'name' => $data['name'] ?? $project->name,
            'description' => array_key_exists('description', $data) ? $data['description'] : $project->description,
        ]);

        return $project->fresh(['creator'])->loadCount([
            'tasks',
            'tasks as overdue_tasks_count' => fn ($q) => $q->where('status', Task::STATUS_OVERDUE),
            'tasks as done_tasks_count' => fn ($q) => $q->where('status', Task::STATUS_DONE),
        ]);
    }

    public function deleteProject(Project $project): void
    {
        $project->delete();
    }
}
