<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')
                ->constrained('projects')
                ->cascadeOnDelete();
            $table->foreignId('assigned_to')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('status', ['TODO', 'IN_PROGRESS', 'DONE', 'OVERDUE', 'CLOSED'])
                ->default('TODO');
            $table->enum('priority', ['LOW', 'MEDIUM', 'HIGH'])
                ->default('MEDIUM');
            $table->dateTime('due_date');
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'due_date'], 'idx_tasks_status_due_date');
            $table->index(['assigned_to', 'status'], 'idx_tasks_assigned_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
