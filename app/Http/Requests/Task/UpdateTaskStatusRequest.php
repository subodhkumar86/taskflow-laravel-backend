<?php

namespace App\Http\Requests\Task;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $task = $this->route('task');

        if (! $user || ! $task instanceof Task) {
            return false;
        }

        return $user->isAdmin() || (int) $task->assigned_to === (int) $user->id;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in([
                Task::STATUS_TODO,
                Task::STATUS_IN_PROGRESS,
                Task::STATUS_DONE,
                Task::STATUS_CLOSED,
            ])],
        ];
    }
}
