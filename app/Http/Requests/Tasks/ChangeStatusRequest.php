<?php

namespace App\Http\Requests\Tasks;

use App\Enums\TaskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeStatusRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'skip_reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function status(): TaskStatus
    {
        return $this->enum('status', TaskStatus::class) ?? TaskStatus::NotStarted;
    }
}
