<?php

namespace App\Http\Requests\Task;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $projectRequired = $this->route('project') ? 'sometimes' : 'required';

        return [
            'project_id' => [$projectRequired, 'integer', 'exists:projects,id'],
            'assigned_to' => ['required', 'integer', 'exists:users,id'],
            'title' => ['required', 'string', 'min:2', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'status' => ['sometimes', 'string', Rule::in([
                Task::STATUS_TODO,
                Task::STATUS_IN_PROGRESS,
                Task::STATUS_DONE,
            ])],
            'priority' => ['required', 'string', Rule::in(Task::PRIORITIES)],
            'due_date' => ['required', 'date'],
        ];
    }
}
