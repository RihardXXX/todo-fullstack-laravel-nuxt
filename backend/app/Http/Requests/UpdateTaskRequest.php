<?php

namespace App\Http\Requests;

use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTaskRequest extends FormRequest
{
    /**
     * Ownership is enforced by TaskPolicy in the controller.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Every field is optional on update (PATCH semantics), but when present
     * it must satisfy the same constraints as on create.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'min:3', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'due_date' => ['sometimes', 'nullable', 'date'],
            'status' => ['sometimes', 'required', Rule::enum(TaskStatus::class)],
        ];
    }
}
