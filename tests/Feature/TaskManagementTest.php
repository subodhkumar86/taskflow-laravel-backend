<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = User::ROLE_USER): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'email' => $role.uniqid().'@example.com',
            'password' => 'Password@123',
            'role' => $role,
        ]);
    }

    public function test_user_can_register_and_login(): void
    {
        $registerResponse = $this->postJson('/api/auth/register', [
            'name' => 'New Tester',
            'email' => 'tester@example.com',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
        ]);

        $registerResponse->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.role', 'user')
            ->assertJsonStructure(['data' => ['user', 'token']]);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'tester@example.com',
            'password' => 'Secret@123',
        ]);

        $loginResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['user', 'token']]);
    }

    public function test_only_admin_can_create_projects_and_tasks(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);
        $user = $this->createUser(User::ROLE_USER);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/projects', ['name' => 'Unauthorized Project'])
            ->assertForbidden();

        $projectResponse = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/projects', [
                'name' => 'Alpha Launch',
                'description' => 'Core launch deliverables',
            ]);

        $projectResponse->assertCreated()->assertJsonPath('data.name', 'Alpha Launch');
        $projectId = $projectResponse->json('data.id');

        $taskResponse = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/tasks', [
                'project_id' => $projectId,
                'assigned_to' => $user->id,
                'title' => 'Build Login Screen',
                'description' => 'React login form with validation',
                'priority' => Task::PRIORITY_HIGH,
                'due_date' => now()->addDays(3)->toIso8601String(),
            ]);

        $taskResponse->assertCreated()
            ->assertJsonPath('data.status', Task::STATUS_TODO)
            ->assertJsonPath('data.assigned_to', $user->id);
    }

    public function test_overdue_rules_enforced_for_transitions_and_admin_closure(): void
    {
        $admin = $this->createUser(User::ROLE_ADMIN);
        $user = $this->createUser(User::ROLE_USER);

        $project = Project::create([
            'name' => 'Overdue Verification',
            'description' => 'Test overdue business rules',
            'created_by' => $admin->id,
        ]);

        $task = Task::create([
            'project_id' => $project->id,
            'assigned_to' => $user->id,
            'created_by' => $admin->id,
            'title' => 'Past Due Task',
            'description' => 'Should auto-mark OVERDUE',
            'status' => Task::STATUS_IN_PROGRESS,
            'priority' => Task::PRIORITY_HIGH,
            'due_date' => now()->subDays(2),
        ]);

        // Listing tasks triggers automatic overdue sync
        $this->actingAs($user, 'sanctum')
            ->getJson('/api/tasks/my')
            ->assertOk()
            ->assertJsonPath('data.0.status', Task::STATUS_OVERDUE);

        // Overdue task cannot return to IN_PROGRESS
        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/tasks/{$task->id}/status", ['status' => Task::STATUS_IN_PROGRESS])
            ->assertStatus(422);

        // Regular user cannot close overdue task
        $this->actingAs($user, 'sanctum')
            ->postJson("/api/tasks/{$task->id}/close-overdue")
            ->assertForbidden();

        // Admin CAN close overdue task
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/tasks/{$task->id}/close-overdue")
            ->assertOk()
            ->assertJsonPath('data.status', Task::STATUS_CLOSED)
            ->assertJsonPath('data.closed_by', $admin->id);
    }
}
