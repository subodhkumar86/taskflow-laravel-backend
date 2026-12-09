<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('tasks:sync-overdue', function () {
    $service = app(\App\Services\OverdueServiceClient::class);
    $result = $service->syncOverdueTasks();
    $this->info('Overdue sync completed: '.json_encode($result));
})->purpose('Trigger Django overdue service to mark past-due tasks as OVERDUE');
