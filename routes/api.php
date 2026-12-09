<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/health', fn () => response()->json([
    'success' => true,
    'message' => 'TaskFlow Laravel API is running.',
    'data' => [
        'service' => 'laravel-backend',
        'timestamp' => now()->toIso8601String(),
    ],
]));

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes (Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    // Auth profile & logout
    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    // Projects (Read access for all authenticated users; write access for Admins)
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::get('/projects/{project}', [ProjectController::class, 'show']);

    // Tasks accessible to authenticated Users & Admins
    Route::get('/tasks/my', [TaskController::class, 'myTasks']);
    Route::get('/tasks/{task}', [TaskController::class, 'show']);
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus']);

    /*
    |----------------------------------------------------------------------
    | Admin-Only Routes (RBAC)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin')->group(function () {
        // Assignable users list
        Route::get('/users', [UserController::class, 'index']);

        // Project management
        Route::post('/projects', [ProjectController::class, 'store']);
        Route::put('/projects/{project}', [ProjectController::class, 'update']);
        Route::patch('/projects/{project}', [ProjectController::class, 'update']);
        Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);

        // Task management & monitoring
        Route::get('/tasks', [TaskController::class, 'index']);
        Route::post('/tasks', [TaskController::class, 'store']);
        Route::post('/projects/{project}/tasks', [TaskController::class, 'storeForProject']);
        Route::put('/tasks/{task}', [TaskController::class, 'update']);
        Route::patch('/tasks/{task}', [TaskController::class, 'update']);
        Route::delete('/tasks/{task}', [TaskController::class, 'destroy']);

        // Overdue task handling (delegates to Django Overdue Service)
        Route::post('/tasks/{task}/close-overdue', [TaskController::class, 'closeOverdue']);
        Route::post('/tasks/sync-overdue', [TaskController::class, 'syncOverdue']);
    });
});
