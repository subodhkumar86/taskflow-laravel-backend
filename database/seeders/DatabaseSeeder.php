<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@taskflow.local'],
            [
                'name' => 'Alex Morgan (Admin)',
                'password' => 'Admin@1234',
                'role' => User::ROLE_ADMIN,
            ]
        );

        $john = User::updateOrCreate(
            ['email' => 'user@taskflow.local'],
            [
                'name' => 'John Carter',
                'password' => 'User@1234',
                'role' => User::ROLE_USER,
            ]
        );

        $jane = User::updateOrCreate(
            ['email' => 'jane@taskflow.local'],
            [
                'name' => 'Jane Lin',
                'password' => 'User@1234',
                'role' => User::ROLE_USER,
            ]
        );

        $projectAlpha = Project::updateOrCreate(
            ['name' => 'Customer Portal Redesign'],
            [
                'description' => 'Modernize the customer self-service portal with new onboarding flows and analytics dashboard.',
                'created_by' => $admin->id,
            ]
        );

        $projectBeta = Project::updateOrCreate(
            ['name' => 'Billing API Migration'],
            [
                'description' => 'Migrate legacy invoicing endpoints to Laravel 11 with automated overdue notifications.',
                'created_by' => $admin->id,
            ]
        );

        Task::updateOrCreate(
            ['project_id' => $projectAlpha->id, 'title' => 'Implement Sanctum Authentication'],
            [
                'description' => 'Set up token-based authentication with login, register, and RBAC middleware.',
                'assigned_to' => $john->id,
                'created_by' => $admin->id,
                'status' => Task::STATUS_DONE,
                'priority' => Task::PRIORITY_HIGH,
                'due_date' => now()->subDays(2),
            ]
        );

        Task::updateOrCreate(
            ['project_id' => $projectAlpha->id, 'title' => 'Build Responsive Project Dashboard'],
            [
                'description' => 'Create React dashboard displaying project cards, task counters, and quick filters.',
                'assigned_to' => $john->id,
                'created_by' => $admin->id,
                'status' => Task::STATUS_IN_PROGRESS,
                'priority' => Task::PRIORITY_HIGH,
                'due_date' => now()->addDays(4),
            ]
        );

        Task::updateOrCreate(
            ['project_id' => $projectAlpha->id, 'title' => 'Audit Legacy Session Cookies'],
            [
                'description' => 'Past-due task demonstrating automatic OVERDUE detection by the Django service.',
                'assigned_to' => $john->id,
                'created_by' => $admin->id,
                'status' => Task::STATUS_IN_PROGRESS,
                'priority' => Task::PRIORITY_MEDIUM,
                'due_date' => now()->subDays(3),
            ]
        );

        Task::updateOrCreate(
            ['project_id' => $projectBeta->id, 'title' => 'Design MySQL Schema & Indexes'],
            [
                'description' => 'Add composite indexes for (status, due_date) to optimize Django overdue scans.',
                'assigned_to' => $jane->id,
                'created_by' => $admin->id,
                'status' => Task::STATUS_TODO,
                'priority' => Task::PRIORITY_MEDIUM,
                'due_date' => now()->addDays(6),
            ]
        );

        Task::updateOrCreate(
            ['project_id' => $projectBeta->id, 'title' => 'Finalize Webhook Retry Policy'],
            [
                'description' => 'Past-due task already flagged OVERDUE for testing Admin-only closure.',
                'assigned_to' => $jane->id,
                'created_by' => $admin->id,
                'status' => Task::STATUS_OVERDUE,
                'priority' => Task::PRIORITY_HIGH,
                'due_date' => now()->subDays(5),
            ]
        );
    }
}
