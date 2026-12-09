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
                'name' => 'Subodh Kumar',
                'password' => 'Admin@1234',
                'role' => User::ROLE_ADMIN,
            ]
        );

        $rahul = User::updateOrCreate(
            ['email' => 'user@taskflow.local'],
            [
                'name' => 'Rahul Verma',
                'password' => 'User@1234',
                'role' => User::ROLE_USER,
            ]
        );

        $priya = User::updateOrCreate(
            ['email' => 'priya@taskflow.local'],
            [
                'name' => 'Priya Sharma',
                'password' => 'User@1234',
                'role' => User::ROLE_USER,
            ]
        );

        $portal = Project::updateOrCreate(
            ['name' => 'Customer Portal Redesign'],
            [
                'description' => 'Revamp onboarding screens, account settings, and order tracking views for web customers.',
                'created_by' => $admin->id,
            ]
        );

        $billing = Project::updateOrCreate(
            ['name' => 'Billing & Invoicing API'],
            [
                'description' => 'Move monthly invoice generation and payment webhooks to the new API gateway.',
                'created_by' => $admin->id,
            ]
        );

        $ops = Project::updateOrCreate(
            ['name' => 'Internal Support Desk'],
            [
                'description' => 'Ticket triage workflow, SLA escalation alerts, and agent assignment dashboard.',
                'created_by' => $admin->id,
            ]
        );

        Task::updateOrCreate(
            ['project_id' => $portal->id, 'title' => 'Set up token authentication & role guards'],
            [
                'description' => 'Configure Sanctum tokens, login/register endpoints, and admin route middleware.',
                'assigned_to' => $rahul->id,
                'created_by' => $admin->id,
                'status' => Task::STATUS_DONE,
                'priority' => Task::PRIORITY_HIGH,
                'due_date' => now()->subDays(2),
            ]
        );

        Task::updateOrCreate(
            ['project_id' => $portal->id, 'title' => 'Build project overview and task filters'],
            [
                'description' => 'Add search, status tabs, and priority filtering on the project workspace screen.',
                'assigned_to' => $rahul->id,
                'created_by' => $admin->id,
                'status' => Task::STATUS_IN_PROGRESS,
                'priority' => Task::PRIORITY_HIGH,
                'due_date' => now()->addDays(4),
            ]
        );

        Task::updateOrCreate(
            ['project_id' => $portal->id, 'title' => 'Clean up legacy session cookie handlers'],
            [
                'description' => 'Remove old cookie fallback paths after migrating clients to bearer tokens.',
                'assigned_to' => $rahul->id,
                'created_by' => $admin->id,
                'status' => Task::STATUS_IN_PROGRESS,
                'priority' => Task::PRIORITY_MEDIUM,
                'due_date' => now()->subDays(3),
            ]
        );

        Task::updateOrCreate(
            ['project_id' => $billing->id, 'title' => 'Add composite DB indexes on invoice queries'],
            [
                'description' => 'Index (status, due_date) and (assigned_to, status) to keep list endpoints fast.',
                'assigned_to' => $priya->id,
                'created_by' => $admin->id,
                'status' => Task::STATUS_TODO,
                'priority' => Task::PRIORITY_MEDIUM,
                'due_date' => now()->addDays(5),
            ]
        );

        Task::updateOrCreate(
            ['project_id' => $billing->id, 'title' => 'Fix payment webhook retry timeout'],
            [
                'description' => 'Handle gateway timeouts with exponential backoff and dead-letter logging.',
                'assigned_to' => $priya->id,
                'created_by' => $admin->id,
                'status' => Task::STATUS_OVERDUE,
                'priority' => Task::PRIORITY_HIGH,
                'due_date' => now()->subDays(4),
            ]
        );

        Task::updateOrCreate(
            ['project_id' => $ops->id, 'title' => 'Export weekly SLA breach report'],
            [
                'description' => 'Generate CSV summary of overdue tickets per team every Monday morning.',
                'assigned_to' => $rahul->id,
                'created_by' => $admin->id,
                'status' => Task::STATUS_TODO,
                'priority' => Task::PRIORITY_LOW,
                'due_date' => now()->addDays(7),
            ]
        );
    }
}
