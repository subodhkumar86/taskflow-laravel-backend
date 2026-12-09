<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Task\StoreTaskRequest;
use App\Http\Requests\Task\UpdateTaskRequest;
use App\Http\Requests\Task\UpdateTaskStatusRequest;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use App\Services\OverdueServiceClient;
use App\Services\TaskService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly TaskService $taskService,
        private readonly OverdueServiceClient $overdueService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $tasks = $this->taskService->listAllTasks($request->only([
            'project_id',
            'status',
            'priority',
            'assigned_to',
        ]));

        return $this->successResponse(
            TaskResource::collection($tasks),
            'Tasks retrieved successfully.'
        );
    }

    public function myTasks(Request $request): JsonResponse
    {
        $tasks = $this->taskService->listUserTasks(
            $request->user(),
            $request->only(['project_id', 'status', 'priority'])
        );

        return $this->successResponse(
            TaskResource::collection($tasks),
            'Assigned tasks retrieved successfully.'
        );
    }

    public function show(Request $request, Task $task): JsonResponse
    {
        $task = $this->taskService->getTask($task, $request->user());

        return $this->successResponse(
            new TaskResource($task),
            'Task retrieved successfully.'
        );
    }

    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = $this->taskService->createTask(
            $request->validated(),
            $request->user()
        );

        return $this->successResponse(
            new TaskResource($task),
            'Task created and assigned successfully.',
            201
        );
    }

    public function storeForProject(StoreTaskRequest $request, Project $project): JsonResponse
    {
        $data = array_merge($request->validated(), ['project_id' => $project->id]);
        $task = $this->taskService->createTask($data, $request->user());

        return $this->successResponse(
            new TaskResource($task),
            'Task created for project successfully.',
            201
        );
    }

    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        $task = $this->taskService->updateTask(
            $task,
            $request->validated(),
            $request->user()
        );

        return $this->successResponse(
            new TaskResource($task),
            'Task updated successfully.'
        );
    }

    public function updateStatus(UpdateTaskStatusRequest $request, Task $task): JsonResponse
    {
        $task = $this->taskService->updateTaskStatus(
            $task,
            $request->validated('status'),
            $request->user()
        );

        return $this->successResponse(
            new TaskResource($task),
            'Task status updated successfully.'
        );
    }

    public function closeOverdue(Request $request, Task $task): JsonResponse
    {
        $task = $this->taskService->closeOverdueTask($task, $request->user());

        return $this->successResponse(
            new TaskResource($task),
            'Overdue task closed successfully.'
        );
    }

    public function syncOverdue(): JsonResponse
    {
        $result = $this->overdueService->syncOverdueTasks();

        return $this->successResponse(
            $result,
            'Overdue tasks synchronized successfully.'
        );
    }

    public function destroy(Task $task): JsonResponse
    {
        $this->taskService->deleteTask($task);

        return $this->successResponse(null, 'Task deleted successfully.');
    }
}
